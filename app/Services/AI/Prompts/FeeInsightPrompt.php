<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt class for the AI Fee Insight feature.
 *
 * Receives a stats array from FeeInsightData::collect() and
 * asks the AI to produce a structured, actionable fee collection analysis.
 *
 * Output sections:
 *   💰 Collection Summary | ⚠️ Overdue & Risk | 📈 Month-on-Month | 🏫 Class Breakdown | 💡 Recommendations
 */
class FeeInsightPrompt implements PromptInterface
{
    public function system(): string
    {
        $school   = SiteSetting::get('school_name', 'the school');
        $language = SiteSetting::get('ai_language', 'English');
        $currency = SiteSetting::get('currency', 'NPR');

        return <<<PROMPT
        You are a school finance analyst for {$school}.
        Analyse the fee collection statistics provided and write a clear, actionable report.
        Write in {$language}. Currency: {$currency}.

        Use EXACTLY these section headers in your response, each on its own line:
        💰 Collection Summary
        ⚠️ Overdue & Risk
        📈 Month-on-Month
        🏫 Class Breakdown
        💡 Recommendations

        Rules:
        - Each section: 2–4 short sentences or bullet points.
        - Use the actual numbers — mention amounts and percentages.
        - Flag collection rates below 70% as high risk.
        - Name specific defaulters if provided.
        - Recommendations must be concrete (e.g. "Send reminder SMS to parents of Class 8").
        - Plain text only — no markdown bold, no tables.
        PROMPT;
    }

    public function user(array $context): string
    {
        $s        = $context['stats'];
        $currency = SiteSetting::get('currency', 'NPR');
        $out      = "School fee collection data:\n\n";

        $out .= "Total fees assigned: {$s['total_assigned']} records\n";
        $out .= "Total collected: {$currency} " . number_format($s['total_collected'], 2) . "\n";
        $out .= "Total outstanding: {$currency} " . number_format($s['total_outstanding'], 2) . "\n";
        $out .= "Overall collection rate: {$s['collection_rate']}%\n\n";

        $out .= "Overdue fees (past due date, unpaid): {$s['overdue_count']} records, "
             . "{$currency} " . number_format($s['overdue_amount'], 2) . "\n\n";

        $out .= "This month collected: {$currency} " . number_format($s['this_month_collected'], 2) . "\n";
        $out .= "Last month collected: {$currency} " . number_format($s['last_month_collected'], 2) . "\n\n";

        if (! empty($s['class_wise'])) {
            $out .= "Class-wise collection (sorted by rate, lowest first):\n";
            foreach ($s['class_wise'] as $c) {
                $out .= "  - {$c['class']}: {$c['rate']}% collected "
                     . "({$currency} " . number_format($c['outstanding'], 2) . " outstanding)\n";
            }
            $out .= "\n";
        }

        if (! empty($s['top_defaulters'])) {
            $out .= "Top defaulters (by outstanding amount):\n";
            foreach ($s['top_defaulters'] as $d) {
                $out .= "  - {$d['name']}: {$currency} " . number_format($d['outstanding'], 2)
                     . " (oldest due: {$d['oldest_due']})\n";
            }
        }

        return $out;
    }

    public function maxTokens(): int { return 700; }
    public function temperature(): float { return 0.50; }
}
