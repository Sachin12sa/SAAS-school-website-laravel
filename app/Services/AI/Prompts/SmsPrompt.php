<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt class for the AI SMS Generator feature.
 *
 * Reads school-specific preferences from SiteSetting:
 *   - ai_language  → output language (English / Nepali / Hindi)
 *   - ai_tone      → writing style (formal / friendly / simple)
 *
 * Context keys expected from AiSmsController:
 *   - description  (string)   what the SMS is about
 *   - audience     (string[]) e.g. ['Employee', 'Student', 'Parent']
 *
 * Output: short SMS text only — max 160 characters, no greetings, no sign-offs.
 */
class SmsPrompt implements PromptInterface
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

        return "You are an SMS drafting assistant for a school. Write a SHORT, clear SMS message (max 160 characters). No greetings, no sign-offs, just the message content. No markdown. Write in {$language} language with a {$toneDesc} tone.";
    }

    public function user(array $context): string
    {
        $description = $context['description'] ?? '';
        $audience    = ! empty($context['audience'])
            ? implode(', ', (array) $context['audience'])
            : 'all school members';

        return "Write a school SMS about: {$description}. Recipients: {$audience}.";
    }

    public function maxTokens(): int
    {
        return 100;
    }

    public function temperature(): float
    {
        return 0.65;
    }
}
