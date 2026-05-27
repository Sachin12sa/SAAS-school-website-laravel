<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt class for the AI Homework Generator feature.
 *
 * Reads school-specific preferences from SiteSetting:
 *   - ai_language  → output language (English / Nepali / Hindi)
 *   - ai_tone      → writing style (formal / friendly / simple)
 *
 * Context keys expected from AiHomeworkController:
 *   - subject  (string)  the subject name
 *   - grade    (string)  class/grade name
 *   - topic    (string)  the assignment topic
 *   - days     (int)     due in N days
 *
 * Output: full homework assignment — task description, what to submit, materials needed.
 */
class HomeworkPrompt implements PromptInterface
{
    private const TONE_MAP = [
        'formal'   => 'professional and official',
        'friendly' => 'warm and approachable',
        'simple'   => 'plain, easy-to-read',
    ];

    // ── PromptInterface ───────────────────────────────────────────────────────

    public function system(): string
    {
        $language = SiteSetting::get('ai_language', 'English');
        $tone     = SiteSetting::get('ai_tone', 'formal');
        $toneDesc = self::TONE_MAP[$tone] ?? 'professional and official';

        return "You are a homework assignment creator for a school. Create a clear, age-appropriate homework assignment. Include: the task description, what students need to submit, and any materials needed. No markdown. Write in {$language} language with a {$toneDesc} tone.";
    }

    public function user(array $context): string
    {
        $subject = $context['subject'] ?? 'General';
        $grade   = $context['grade'] ?? 'unknown';
        $topic   = $context['topic'] ?? '';
        $days    = $context['days'] ?? 1;

        return "Create a homework assignment for {$subject} class, grade {$grade}. Topic: {$topic}. Due in {$days} days.";
    }

    public function maxTokens(): int
    {
        return 400;
    }

    public function temperature(): float
    {
        return 0.75;
    }
}
