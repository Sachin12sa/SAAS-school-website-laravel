<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt class for the AI Report Remarks Generator feature.
 *
 * Reads school-specific preferences from SiteSetting:
 *   - ai_language  → output language (English / Nepali / Hindi)
 *   - ai_tone      → writing style (formal / friendly / simple)
 *
 * Context keys expected from AiReportRemarkController:
 *   - grade       (string)  the student's grade/class
 *   - subject     (string)  subject being remarked on
 *   - performance (string)  excellent / good / average / poor
 *   - attendance  (int)     attendance percentage 0–100
 *   - notes       (string)  optional additional context
 *
 * Output: 2–3 sentence report card remark — encouraging, specific, professional.
 */
class ReportRemarkPrompt implements PromptInterface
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

        return "You are a school report card remark writer. Write a concise, encouraging remark (2-3 sentences max) for a student's report card. Be specific, constructive, and professional. No markdown. Write in {$language} language with a {$toneDesc} tone.";
    }

    public function user(array $context): string
    {
        $grade       = $context['grade'] ?? 'unknown';
        $subject     = $context['subject'] ?? 'General';
        $performance = $context['performance'] ?? 'average';
        $attendance  = $context['attendance'] ?? 0;
        $notes       = $context['notes'] ?? 'None';

        return "Write a report card remark for a student in grade {$grade}, subject {$subject}. Performance: {$performance}. Attendance: {$attendance}%. Additional notes: {$notes}.";
    }

    public function maxTokens(): int
    {
        return 200;
    }

    public function temperature(): float
    {
        return 0.8;
    }
}
