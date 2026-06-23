<?php

namespace App\Services\AI\Providers;

/**
 * Optional capability: a provider that supports OpenAI-style function/tool
 * calling. AgentRunner advertises tools and drives the loop only for providers
 * that implement this; others fall back to a plain single-turn answer.
 *
 * Messages and tools are always the OpenAI shape — providers whose native API
 * differs (e.g. Claude) translate internally and return an OpenAI-shaped
 * assistant message so AgentRunner stays provider-agnostic.
 */
interface SupportsToolCalling
{
    /**
     * One tool-calling turn. Returns the RAW assistant message so the caller can
     * detect tool_calls and continue the loop.
     *
     * @param  array  $messages  OpenAI-shape messages (system/user/assistant/tool)
     * @param  array  $tools     OpenAI function-tool schemas (empty = plain turn)
     * @return array{ok: bool, message?: array, finish_reason?: ?string,
     *               promptTokens?: int, completionTokens?: int, model?: string,
     *               durationMs: int, error?: string}
     */
    public function chatWithTools(array $messages, string $model, int $maxTokens, float $temperature, array $tools = []): array;
}
