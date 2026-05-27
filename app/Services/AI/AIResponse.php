<?php

namespace App\Services\AI;

/**
 * Immutable value object representing what comes BACK from the AI provider.
 *
 * Every provider must return this — AIService reads only this object.
 * This means swapping Claude for OpenAI never touches AIService.
 *
 * Using readonly so no property can be mutated after construction.
 */
readonly class AIResponse
{
    public function __construct(
        /** Whether the API call succeeded. Always check this first. */
        public bool $success,

        /** The generated text. Empty string on failure — never null. */
        public string $content,

        /** Tokens used in the prompt / system message. */
        public int $promptTokens,

        /** Tokens used in the completion / response. */
        public int $completionTokens,

        /** Provider name — 'claude' or 'openai'. Comes from provider::name(). */
        public string $provider,

        /** Model identifier as returned / used by the provider. */
        public string $model,

        /** Estimated cost in USD based on provider pricing. */
        public float $costUsd,

        /** Wall-clock time in milliseconds for the API round-trip. */
        public int $durationMs,

        /** Error description if success is false. Null on success. */
        public ?string $error = null,
    ) {}

    // ── Factory helpers ───────────────────────────────────────────────────────

    /**
     * Build a failure response without repeating all zero-value boilerplate.
     * Call this inside provider catch blocks.
     */
    public static function failure(
        string $error,
        string $provider,
        string $model,
        int    $durationMs = 0,
    ): self {
        return new self(
            success:          false,
            content:          '',
            promptTokens:     0,
            completionTokens: 0,
            provider:         $provider,
            model:            $model,
            costUsd:          0.0,
            durationMs:       $durationMs,
            error:            $error,
        );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function totalTokens(): int
    {
        return $this->promptTokens + $this->completionTokens;
    }

    public function formattedCost(): string
    {
        return '$' . number_format($this->costUsd, 4);
    }

    public function formattedDuration(): string
    {
        if ($this->durationMs < 1000) return $this->durationMs . 'ms';
        return round($this->durationMs / 1000, 1) . 's';
    }
}
