<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt class for the AI Website Content Generator feature.
 *
 * Supported content types:
 *   - news_post          → school news article (title + body paragraphs)
 *   - event_description  → upcoming/past event write-up
 *   - about_section      → school "About Us" / profile paragraph(s)
 *   - announcement       → general promotional / informational announcement
 *
 * Context keys expected from AiWebsiteContentController:
 *   - content_type  (string)  one of the four slugs above
 *   - topic         (string)  what the content is about
 *   - key_points    (string)  optional bullet points / extra details
 *
 * Output format:
 *   Line 1:  TITLE: <suggested title>
 *   Line 2+: <body paragraphs, plain text, no markdown>
 *
 * The controller splits on the first newline to extract title and body.
 */
class WebsiteContentPrompt implements PromptInterface
{
    private const TONE_MAP = [
        'formal'   => 'professional and formal',
        'friendly' => 'warm and welcoming',
        'simple'   => 'clear and easy-to-read',
    ];

    private const TYPE_GUIDANCE = [
        'news_post' => [
            'label'  => 'School News Article',
            'hint'   => 'Write as a third-person school news article suitable for the school website.',
        ],
        'event_description' => [
            'label'  => 'Event Description',
            'hint'   => 'Write an engaging event description that informs and excites readers.',
        ],
        'about_section' => [
            'label'  => 'About Us Section',
            'hint'   => 'Write warm, confident school profile copy that builds trust with parents.',
        ],
        'announcement' => [
            'label'  => 'General Announcement',
            'hint'   => 'Write a clear, friendly announcement that gets the message across quickly.',
        ],
    ];

    // ── PromptInterface ───────────────────────────────────────────────────────

    public function system(): string
    {
        $school   = SiteSetting::get('school_name', 'the school');
        $language = SiteSetting::get('ai_language', 'English');
        $tone     = SiteSetting::get('ai_tone', 'formal');
        $toneDesc = self::TONE_MAP[$tone] ?? 'professional and formal';

        return <<<PROMPT
        You are a professional content writer for {$school}'s website.
        Write in {$language} using {$toneDesc} language.

        ALWAYS format your output exactly like this:
        TITLE: <a concise, compelling title for the content>
        <blank line>
        <body — 3 to 5 short paragraphs of plain text>

        Rules:
        - First line MUST start with "TITLE: " followed by the title.
        - Then one blank line.
        - Then the body — plain paragraphs only.
        - Do NOT use markdown (no **, no ##, no bullet lists).
        - Do NOT include salutations, sign-offs, or dates.
        - Keep each paragraph under 4 sentences.
        - Do NOT repeat the title in the body.
        PROMPT;
    }

    public function user(array $context): string
    {
        $type      = $context['content_type'] ?? 'news_post';
        $guidance  = self::TYPE_GUIDANCE[$type] ?? self::TYPE_GUIDANCE['news_post'];
        $topic     = $context['topic'] ?? '';
        $keyPoints = trim($context['key_points'] ?? '');

        $prompt = "{$guidance['hint']}\n\nTopic: {$topic}";

        if ($keyPoints !== '') {
            $prompt .= "\n\nKey points to include:\n{$keyPoints}";
        }

        return $prompt;
    }

    public function maxTokens(): int
    {
        return 600;
    }

    public function temperature(): float
    {
        return 0.75;
    }

    // ── Static helpers (used by the controller) ───────────────────────────────

    /** All supported content type slugs → human-readable labels. */
    public static function typeLabels(): array
    {
        return array_map(fn ($t) => $t['label'], self::TYPE_GUIDANCE);
    }

    /**
     * Parse the AI response into [title, body].
     * Handles cases where the model doesn't follow the format exactly.
     */
    public static function parseContent(string $raw): array
    {
        $lines = explode("\n", trim($raw));
        $title = '';
        $body  = $raw; // fallback: use everything as body

        if (isset($lines[0]) && str_starts_with(trim($lines[0]), 'TITLE:')) {
            $title = trim(substr(trim($lines[0]), 6)); // strip "TITLE: "
            $body  = trim(implode("\n", array_slice($lines, 1)));
        }

        // Strip any leading blank line from body
        $body = ltrim($body);

        return [$title, $body];
    }
}
