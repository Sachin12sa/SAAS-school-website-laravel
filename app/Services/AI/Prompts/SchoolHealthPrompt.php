<?php

namespace App\Services\AI\Prompts;

use App\Models\SiteSetting;

/**
 * Prompt for the AI School Health Report — the unified hub insight.
 *
 * Receives combined stats from SchoolHealthData::collect($days) and
 * produces a structured school-wide health analysis covering attendance,
 * fees, academics, staff, and actionable recommendations.
 *
 * Output sections:
 *   🏫 Executive Summary
 *   📊 Attendance Analysis
 *   💰 Fee Collection Status
 *   📚 Academic Performance
 *   👔 Staff & Operations
 *   💡 Key Recommendations
 */
class SchoolHealthPrompt implements PromptInterface
{
    public function system(): string
    {
        $school   = SiteSetting::get('school_name', 'the school');
        $language = SiteSetting::get('ai_language', 'English');

        return <<<PROMPT
        You are a school management analytics consultant for {$school}.
        You are given a snapshot of real school data and must produce a clear,
        professional school health report for the school administrator.
        Write in {$language}.

        Use EXACTLY these section headers on their own lines:
        🏫 Executive Summary
        📊 Attendance Analysis
        💰 Fee Collection Status
        📚 Academic Performance
        👔 Staff & Operations
        💡 Key Recommendations

        Rules:
        - Executive Summary: 3–4 sentences covering the overall health of the school.
        - Each other section: 3–5 concrete sentences or bullet points using the data.
        - Be specific — use exact percentages and counts from the data provided.
        - Flag attendance below 85% as a concern. Flag fee collection below 70% as critical.
        - If exam data is not available, say "Exam data not available for this period."
        - Recommendations must be specific, numbered, and actionable (max 5).
        - Plain text only — no markdown bold/italic, no tables, no asterisks.
        - Tone: professional, factual, helpful.
        PROMPT;
    }

    public function user(array $context): string
    {
        $s = $context['stats'];

        $periodLabel = match ((int) $s['period_days']) {
            1       => 'Today',
            7       => 'Last 7 days (this week)',
            30      => 'Last 30 days (this month)',
            180     => 'Last 6 months',
            365     => 'Last 12 months (this year)',
            default => "Last {$s['period_days']} days",
        };

        $out  = "School Health Report — {$periodLabel} ({$s['from']} to {$s['to']})\n\n";

        // School profile
        $out .= "SCHOOL PROFILE:\n";
        $out .= "Students: {$s['total_students']}  Teachers: {$s['total_teachers']}  ";
        $out .= "Staff: {$s['total_staff']}  Classes: {$s['total_classes']}\n\n";

        // Attendance
        $out .= "ATTENDANCE DATA:\n";
        if ($s['att_total_records'] > 0) {
            $out .= "Records in period: {$s['att_total_records']} (covering {$s['att_unique_students']} students)\n";
            $out .= "Present: {$s['att_present']}  Absent: {$s['att_absent']}  Late: {$s['att_late']}\n";
            $out .= "Overall attendance rate: {$s['att_rate']}%\n";
            if ($s['teacher_att_rate'] !== null) {
                $out .= "Teacher attendance rate: {$s['teacher_att_rate']}%\n";
            }
            if (! empty($s['att_top_absent'])) {
                $out .= "Most absent students: ";
                $parts = [];
                foreach ($s['att_top_absent'] as $st) {
                    $parts[] = "{$st['name']} ({$st['days']} days)";
                }
                $out .= implode(', ', $parts) . "\n";
            }
        } else {
            $out .= "No attendance records found for this period.\n";
        }
        $out .= "\n";

        // Fees
        $out .= "FEE COLLECTION DATA:\n";
        $out .= "Total assigned: NPR " . number_format($s['fee_total_assigned'], 2) . "\n";
        $out .= "Collected (all-time): NPR " . number_format($s['fee_collected'], 2) . "  ({$s['fee_rate']}%)\n";
        $out .= "Collected in this period: NPR " . number_format($s['fee_period_collected'], 2) . "\n";
        $out .= "Overdue fees: {$s['fee_overdue_count']} students owe NPR " . number_format($s['fee_overdue_amount'], 2) . "\n\n";

        // Academics
        $out .= "ACADEMIC DATA:\n";
        if (! empty($s['exam_data'])) {
            $out .= "Exam entries in period: {$s['exam_data']['total_entries']}\n";
            $out .= "Average marks: {$s['exam_data']['avg_percentage']}\n";
            $out .= "Highest: {$s['exam_data']['highest']}  Lowest: {$s['exam_data']['lowest']}\n";
        } else {
            $out .= "No exam result data available for this period.\n";
        }
        $out .= "\n";

        // Activity
        $out .= "ACTIVITY METRICS:\n";
        $out .= "AI feature usage: {$s['ai_calls_period']} calls in this period\n";
        $out .= "Notices published: {$s['notices_period']}\n";

        return $out;
    }

    public function maxTokens(): int    { return 900; }
    public function temperature(): float { return 0.5; }
}
