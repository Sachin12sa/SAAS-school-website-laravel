<?php

namespace App\Services\AI\Prompts;

/**
 * Contract every AI prompt class must satisfy.
 *
 * Prompt classes keep prompts out of controllers and AIService.
 * Each feature (notices, SMS, homework, report remarks…) gets its own class.
 *
 * AIService calls:
 *   new AIRequest(
 *       systemPrompt: $prompt->system(),
 *       userPrompt:   $prompt->user($context),
 *       model:        SiteSetting::get('ai_model'),
 *       maxTokens:    $prompt->maxTokens(),
 *       temperature:  $prompt->temperature(),
 *   )
 *
 * Implementing classes live in app/Services/AI/Prompts/:
 *   - NoticePrompt       (built in step 13)
 *   - SmsPrompt          (built with SMS generator)
 *   - HomeworkPrompt
 *   - ReportRemarkPrompt
 */
interface PromptInterface
{
    /**
     * The AI's role, rules, language, tone and safety instructions.
     * This is the system message sent before every user turn.
     * Read SiteSetting for language and tone so each school can customise.
     */
    public function system(): string;

    /**
     * The actual request built from the caller's context array.
     *
     * $context is the raw data passed by the controller (description, class,
     * student IDs, date range etc.). Prompt classes decide how to format it.
     *
     * Keep PII out of prompts where possible — use IDs and aggregates.
     */
    public function user(array $context): string;

    /**
     * Maximum tokens the AI may return for this feature.
     * Keep it tight — paying per token, and smaller = faster.
     *
     * Rough guides:
     *   Notice / SMS:   300 – 500
     *   Homework:       500 – 800
     *   Report remarks: 150 – 300 per student
     *   Summaries:      600 – 1200
     */
    public function maxTokens(): int;

    /**
     * Sampling temperature (0.0 – 1.0).
     *
     *   0.3 – 0.5  Structured / factual output (remarks, summaries)
     *   0.6 – 0.8  Balanced creative / informative (notices, homework)
     *   0.8 – 1.0  Highly creative (marketing copy, website content)
     */
    public function temperature(): float;
}
