<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt class for the AI Notice Generator feature.
 *
 * Reads school-specific preferences from SiteSetting:
 *   - ai_language  → output language (English / Nepali / Hindi)
 *   - ai_tone      → writing style (formal / friendly / simple)
 *   - school_name  → included in the system role for context
 *
 * Context keys expected from AiNoticeController:
 *   - description  (string)   what the notice is about
 *   - audience     (string[]) e.g. ['Employee', 'Student', 'Parent']
 *
 * Output: body text only — no subject line, no greeting, no sign-off.
 * The school admin fills title/dates after reviewing.
 */
class NoticePrompt implements PromptInterface
{
    private const TONE_MAP = [
        'formal'   => 'professional and official',
        'friendly' => 'warm and approachable',
        'simple'   => 'plain, easy-to-read',
    ];

    // ── PromptInterface ───────────────────────────────────────────────────────

    public function system(): string
    {
        $school   = SiteSetting::get('school_name', 'the school');
        $language = SiteSetting::get('ai_language', 'English');
        $tone     = SiteSetting::get('ai_tone', 'formal');
        $toneDesc = self::TONE_MAP[$tone] ?? 'professional and official';

        return <<<PROMPT
        You are a notice writer for {$school}.
        Write in {$language} using {$toneDesc} language.
        Output ONLY the notice body text — 3 to 5 short paragraphs.
        Do NOT include: a subject line, salutation (Dear...), sign-off, date, or school name.
        Do NOT use markdown formatting — plain paragraphs only.
        Keep each paragraph under 4 sentences.
        PROMPT;
    }

    public function user(array $context): string
    {
        $description = $context['description'] ?? '';
        $audience    = ! empty($context['audience'])
            ? implode(', ', (array) $context['audience'])
            : 'all school members';

        return "Write a school notice about: {$description}. Intended for: {$audience}.";
    }

    public function maxTokens(): int
    {
        return 450;
    }

    public function temperature(): float
    {
        return 0.72;
    }
}
