<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt class for the AI Exam Insight feature.
 *
 * Receives a stats array from ExamInsightData::collect() and
 * asks the AI to produce a structured, actionable exam performance analysis.
 *
 * Output sections:
 *   📝 Exam Summary | 📊 Performance Overview | 🏆 Top Performers | ⚠️ At-Risk Students | 💡 Recommendations
 */
class ExamInsightPrompt implements PromptInterface
{
    public function system(): string
    {
        $school   = SiteSetting::get('school_name', 'the school');
        $language = SiteSetting::get('ai_language', 'English');

        return <<<PROMPT
        You are a school academic analyst for {$school}.
        Analyse the examination results provided and write a clear, actionable report.
        Write in {$language}.

        Use EXACTLY these section headers in your response, each on its own line:
        📝 Exam Summary
        📊 Performance Overview
        🏆 Top Performers
        ⚠️ At-Risk Students
        💡 Recommendations

        Rules:
        - Each section: 2–4 short sentences or bullet points.
        - Use the actual numbers.
        - Flag class averages below 50% as concerning.
        - Name specific students where provided.
        - Recommendations must be actionable (e.g. "Schedule remedial classes for Class 7").
        - Plain text only — no markdown bold, no tables.
        PROMPT;
    }

    public function user(array $context): string
    {
        $s   = $context['stats'];
        $out = "Exam: {$s['exam_name']}\n\n";

        $out .= "Students: {$s['total_students']}  Absent: {$s['absent_count']}\n";
        $out .= "Average score: {$s['average_score']} marks\n";
        $out .= "Pass rate: {$s['pass_rate']}%\n\n";

        if (! empty($s['class_wise'])) {
            $out .= "Class-wise averages (sorted highest first):\n";
            foreach ($s['class_wise'] as $c) {
                $out .= "  - {$c['class']}: avg {$c['avg']} marks, {$c['students']} students, {$c['absent']} absent\n";
            }
            $out .= "\n";
        }

        if (! empty($s['top_performers'])) {
            $out .= "Top performers:\n";
            foreach ($s['top_performers'] as $p) {
                $out .= "  - {$p['name']}: {$p['marks']} marks\n";
            }
            $out .= "\n";
        }

        if (! empty($s['at_risk'])) {
            $out .= "Lowest scoring students (at-risk):\n";
            foreach ($s['at_risk'] as $p) {
                $out .= "  - {$p['name']}: {$p['marks']} marks\n";
            }
        }

        return $out;
    }

    public function maxTokens(): int { return 700; }
    public function temperature(): float { return 0.55; }
}
