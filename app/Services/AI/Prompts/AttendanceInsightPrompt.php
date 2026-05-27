<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt class for the AI Attendance Insight feature.
 *
 * Receives a stats array from AttendanceInsightData::collect() and
 * asks the AI to produce a structured, actionable attendance analysis.
 *
 * Output sections expected:
 *   📊 Overview | ⚠️ Concerns | 📅 Patterns | 👥 At-Risk Students | 💡 Recommendations
 *
 * Context keys expected from AiInsightController:
 *   - stats  (array)  the full stats array from AttendanceInsightData::collect()
 */
class AttendanceInsightPrompt implements PromptInterface
{
    public function system(): string
    {
        $school   = SiteSetting::get('school_name', 'the school');
        $language = SiteSetting::get('ai_language', 'English');

        return <<<PROMPT
        You are a school analytics assistant for {$school}.
        Analyse the attendance statistics provided and write a clear, actionable report.
        Write in {$language}.

        Use EXACTLY these section headers in your response, each on its own line:
        📊 Overview
        ⚠️ Concerns
        📅 Patterns
        👥 At-Risk Students
        💡 Recommendations

        Rules:
        - Each section: 2–4 short sentences or bullet points.
        - Be specific — use the numbers provided.
        - Flag anything below 80% attendance as a concern.
        - List at-risk students by name if provided.
        - Recommendations must be concrete and actionable.
        - Plain text only — no markdown bold, no tables.
        PROMPT;
    }

    public function user(array $context): string
    {
        $s   = $context['stats'];
        $out = "School attendance data — last {$s['period_days']} days ({$s['from']} to {$s['to']}):\n\n";

        $out .= "Overall: {$s['total_students']} students tracked, {$s['total_records']} records\n";
        $out .= "Present: {$s['present']}  Absent: {$s['absent']}  Late: {$s['late']}  Half-day: {$s['half_day']}\n";
        $out .= "Overall attendance rate: {$s['overall_rate']}%\n\n";

        if (! empty($s['class_wise'])) {
            $out .= "Class-wise rates (sorted lowest first):\n";
            foreach ($s['class_wise'] as $c) {
                $out .= "  - {$c['class']}: {$c['rate']}% ({$c['absent']} absences)\n";
            }
            $out .= "\n";
        }

        if (! empty($s['at_risk'])) {
            $out .= "Most absent students:\n";
            foreach ($s['at_risk'] as $st) {
                $out .= "  - {$st['name']}: {$st['absent_days']} absences\n";
            }
            $out .= "\n";
        }

        if (! empty($s['day_of_week'])) {
            $out .= "Absences by day of week: ";
            $parts = [];
            foreach ($s['day_of_week'] as $day => $cnt) {
                if ($cnt > 0) $parts[] = "{$day}: {$cnt}";
            }
            $out .= implode(', ', $parts) . "\n";
        }

        return $out;
    }

    public function maxTokens(): int { return 700; }
    public function temperature(): float { return 0.55; }
}
