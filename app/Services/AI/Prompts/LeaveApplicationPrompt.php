<?php

namespace App\Services\AI\Prompts;

/**
 * Prompt for generating a professional leave application reason.
 *
 * Context keys:
 *   leave_type   string  e.g. "Sick Leave", "Casual Leave", "Medical Leave"
 *   days         int     number of days requested
 *   reason_hint  string  brief context from the staff member, e.g. "fever and cold"
 *   tone         string  'formal' | 'sincere' | 'compassionate'
 */
class LeaveApplicationPrompt implements PromptInterface
{
    public function system(): string
    {
        return <<<'PROMPT'
You are an HR writing assistant for a school management system.
Your task is to write a professional leave application reason for a school staff member.

Rules:
- Write in first person (I / my)
- Be formal, respectful, and concise — 3 to 5 sentences maximum
- Do NOT include salutations, subject lines, or sign-off (just the reason body)
- Do NOT invent specific dates — use natural phrases like "the requested period"
- End with a brief note of assurance (handover, or prompt recovery)
- Sound genuine, not robotic
PROMPT;
    }

    public function user(array $context): string
    {
        $type  = $context['leave_type']   ?? 'leave';
        $days  = (int) ($context['days']  ?? 1);
        $hint  = $context['reason_hint']  ?? '';
        $tone  = $context['tone']         ?? 'formal';

        $dayLabel = $days === 1 ? '1 day' : "{$days} days";

        return <<<TEXT
Write a {$tone} leave application reason body for a school staff member.

Leave type : {$type}
Duration   : {$dayLabel}
Context    : {$hint}

Write ONLY the reason paragraph — 3 to 5 sentences. No greeting, no closing, no subject line.
TEXT;
    }

    public function maxTokens(): int   { return 350; }
    public function temperature(): float { return 0.72; }
}
