<?php

namespace App\Services\AI\Proactive;

/**
 * A proactive rule the system evaluates on a schedule (Phase 4). When its
 * condition is met it returns a proposed action; ProactiveAgent then files it as
 * an AiActionDraft for admin approval. Rules run inside an initialized tenant
 * context and must scope every query to tenant('id').
 */
interface ProactiveRule
{
    /** Stable identifier used to de-duplicate proposals (one pending per rule). */
    public function key(): string;

    /**
     * Evaluate against the current tenant. Return a proposal, or null when there
     * is nothing worth proposing right now.
     *
     * @return array{tool: string, args: array, summary: string}|null
     */
    public function evaluate(): ?array;
}
