<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt for the AI Risk Analysis feature (Max plan).
 *
 * Sections:
 *   🚨 Critical Alerts | 📉 Dropout Risk | 💸 Fee Default Risk | 👔 Staff Signals | 🛡️ Action Plan
 */
class RiskAnalysisPrompt implements PromptInterface
{
    public function system(): string
    {
        $school   = SiteSetting::get('school_name', 'the school');
        $language = SiteSetting::get('ai_language', 'English');

        return <<<PROMPT
        You are an early-warning risk analyst for {$school}.
        Analyse the risk signals provided and write a concise, actionable risk report.
        Write in {$language}.

        Use EXACTLY these section headers on their own lines:
        🚨 Critical Alerts
        📉 Dropout Risk
        💸 Fee Default Risk
        👔 Staff Signals
        🛡️ Action Plan

        Rules:
        - Be direct and urgent where warranted — this is a risk report, not a summary.
        - Each section: 2–5 bullet points or short sentences.
        - Name specific students and staff where provided.
        - Prioritise by severity (most urgent first).
        - Action Plan: 3–5 concrete, time-bound actions (e.g. "Call parents of X within 48 hours").
        - Plain text only — no markdown bold, no tables.
        PROMPT;
    }

    public function user(array $context): string
    {
        $s        = $context['stats'];
        $currency = SiteSetting::get('currency', 'NPR');
        $out      = "School risk data as of {$s['analysis_date']}:\n\n";

        // Dropout risk
        $out .= "STUDENT DROPOUT RISK\n";
        $out .= "Threshold: {$s['absence_threshold']}+ absences in last {$s['attendance_window']} days\n";
        $out .= "At-risk count: {$s['dropout_risk_count']}\n";
        if (! empty($s['dropout_risk'])) {
            foreach ($s['dropout_risk'] as $r) {
                $out .= "  - {$r['name']} ({$r['class']}): {$r['absent_count']} absences\n";
            }
        } else {
            $out .= "  No students above threshold.\n";
        }
        $out .= "\n";

        // Fee risk
        $out .= "FEE DEFAULT RISK\n";
        $out .= "Total overdue students: {$s['total_overdue_students']}\n";
        $out .= "Total overdue amount: {$currency} " . number_format($s['total_overdue_amount'], 2) . "\n";
        $out .= "High-risk (30+ days overdue):\n";
        if (! empty($s['fee_risk'])) {
            foreach ($s['fee_risk'] as $r) {
                $out .= "  - {$r['name']}: {$currency} " . number_format($r['outstanding'], 2)
                     . " outstanding (since {$r['oldest_due']})\n";
            }
        } else {
            $out .= "  None above 30-day threshold.\n";
        }
        $out .= "\n";

        // Staff absences
        $out .= "STAFF ABSENCE SIGNALS (this month)\n";
        if (! empty($s['staff_absence'])) {
            foreach ($s['staff_absence'] as $r) {
                $out .= "  - {$r['name']}: {$r['absent_days']} absences\n";
            }
        } else {
            $out .= "  No staff absence data available.\n";
        }

        return $out;
    }

    public function maxTokens(): int  { return 800; }
    public function temperature(): float { return 0.45; }
}
