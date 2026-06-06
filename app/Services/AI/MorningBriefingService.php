<?php

namespace App\Services\AI;

use App\Models\AiUsageLog;
use App\Models\SiteSetting;
use App\Services\AI\AIFeatures;
use App\Services\AI\Providers\GroqProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Morning Briefing Service
 *
 * Collects live school data and generates a concise AI-written
 * morning briefing for the principal / admin team.
 *
 * Uses Groq (free, 6,000 RPM) directly — bypasses the full AIService
 * guard chain because this is a system-generated call, not a user request.
 *
 * Called by: SendMorningBriefings artisan command (every 5 min, time-gated).
 */
class MorningBriefingService
{
    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Generate the full briefing for the current tenant.
     *
     * Returns an array ready to pass to SchoolAlertNotification:
     *   title   → short headline  e.g. "Morning Briefing — 29 May"
     *   body    → multi-line text e.g. "👥 342 students (18 absent)…"
     *   summary → one-line plain text for push/SMS
     *   url     → dashboard link
     *
     * Returns null on complete failure (no data AND Groq unavailable).
     *
     * @return array{title:string, body:string, summary:string, url:string}|null
     */
    public function generate(): ?array
    {
        try {
            $data = $this->collectData();
            $body = $this->generateText($data);

            // Build the dashboard URL manually — this service runs inside an artisan
            // command where there is no HTTP request, so route() cannot resolve the
            // tenant subdomain from the host. Build it from APP_URL + subdomain.
            $subdomain = tenant('subdomain') ?? tenant('id');
            $appBase   = rtrim(config('app.url', 'http://localhost'), '/');
            // Replace the central domain with the tenant subdomain domain.
            // e.g. https://app.yoursaas.com → https://school.yoursaas.com
            $centralHost  = parse_url($appBase, PHP_URL_HOST) ?? 'localhost';
            $tenantHost   = $subdomain . '.' . ltrim(preg_replace('/^[^.]+\./', '', $centralHost), '.');
            $scheme       = parse_url($appBase, PHP_URL_SCHEME) ?? 'https';
            $dashUrl      = $scheme . '://' . $tenantHost . '/admin/dashboard';

            return [
                'title'   => '🌅 Morning Briefing — ' . now()->format('d M Y'),
                'body'    => $body,
                'summary' => $this->buildSummaryLine($data),
                'url'     => $dashUrl,
            ];
        } catch (\Throwable $e) {
            Log::error('[MorningBriefing] Failed to generate briefing', [
                'tenant_id' => tenant('id'),
                'error'     => $e->getMessage(),
            ]);
            return null;
        }
    }

    // ── Data collection ───────────────────────────────────────────────────────

    /**
     * Collect live school snapshot — same modules as the Copilot context builder
     * but focussed on the metrics that matter most for a morning brief.
     */
    public function collectData(): array
    {
        $tid   = tenant('id');
        $today = now()->toDateString();
        $month = now()->format('Y-m');
        $c     = SiteSetting::get('currency', 'NPR');

        $d = [
            'school_name' => SiteSetting::get('school_name', 'the school'),
            'date'        => now()->format('l, d F Y'),
            'currency'    => $c,
        ];

        // ── Students & Staff ──────────────────────────────────────────────────
        try {
            $d['total_students'] = DB::table('users')->where('tenant_id', $tid)->where('user_type', 3)->count();
            $d['total_staff']    = DB::table('users')->where('tenant_id', $tid)->where('user_type', 2)->count();
        } catch (\Throwable) {}

        // ── Student Attendance ────────────────────────────────────────────────
        try {
            $att = DB::table('student_attendances')
                ->where('tenant_id', $tid)->where('attendance_date', $today)
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type=1) AS present, SUM(attendance_type=2) AS absent')
                ->first();
            $d['att_total']   = (int) ($att->total   ?? 0);
            $d['att_present'] = (int) ($att->present ?? 0);
            $d['att_absent']  = (int) ($att->absent  ?? 0);
            $d['att_rate']    = $d['att_total'] > 0
                ? round($d['att_present'] / $d['att_total'] * 100, 1) : null;
        } catch (\Throwable) {}

        // ── Teacher Attendance ────────────────────────────────────────────────
        try {
            $tAtt = DB::table('teacher_attendances')
                ->where('tenant_id', $tid)->where('attendance_date', $today)
                ->selectRaw('COUNT(*) AS total, SUM(attendance_type=1) AS present, SUM(attendance_type=2) AS absent')
                ->first();
            $d['teacher_total']   = (int) ($tAtt->total   ?? 0);
            $d['teacher_present'] = (int) ($tAtt->present ?? 0);
            $d['teacher_absent']  = (int) ($tAtt->absent  ?? 0);

            // Names of absent teachers (up to 5)
            if (($d['teacher_absent'] ?? 0) > 0) {
                $absentTeachers = DB::table('teacher_attendances as ta')
                    ->join('users as u', 'u.id', '=', 'ta.user_id')
                    ->where('ta.tenant_id', $tid)
                    ->where('ta.attendance_date', $today)
                    ->where('ta.attendance_type', 2)
                    ->select('u.name')
                    ->limit(5)
                    ->pluck('u.name')
                    ->toArray();
                $d['absent_teacher_names'] = $absentTeachers;
            }
        } catch (\Throwable) {}

        // ── Fees ─────────────────────────────────────────────────────────────
        try {
            $fee = DB::table('student_fees')
                ->where('tenant_id', $tid)->where('is_delete', 0)
                ->whereIn('status', ['pending', 'partial'])
                ->selectRaw('SUM(final_amount - COALESCE(paid_amount,0)) AS outstanding, COUNT(*) AS cnt')
                ->first();
            $d['outstanding_fees']  = round((float) ($fee->outstanding ?? 0), 2);
            $d['outstanding_count'] = (int) ($fee->cnt ?? 0);

            $d['overdue_count'] = DB::table('student_fees')
                ->where('tenant_id', $tid)->where('is_delete', 0)
                ->where('due_date', '<', $today)->whereIn('status', ['pending', 'partial'])->count();

            $d['fees_collected_month'] = round((float) DB::table('student_fees')
                ->where('tenant_id', $tid)->where('is_delete', 0)->where('status', 'paid')
                ->whereRaw("DATE_FORMAT(updated_at,'%Y-%m') = ?", [$month])->sum('paid_amount'), 2);
        } catch (\Throwable) {}

        // ── Pending Actions ───────────────────────────────────────────────────
        try {
            $d['leaves_pending'] = DB::table('staff_leave_applications')
                ->where('tenant_id', $tid)->where('status', 'pending')->count();
        } catch (\Throwable) {}

        try {
            $d['enquiries_pending'] = DB::table('reception_admission_enquiries')
                ->where('tenant_id', $tid)->where('status', 'pending')->count();
        } catch (\Throwable) {}

        // ── Upcoming Exam ─────────────────────────────────────────────────────
        try {
            $exam = DB::table('exams')->where('tenant_id', $tid)
                ->where('start_date', '>=', $today)
                ->orderBy('start_date')->first(['name', 'start_date']);
            if ($exam) {
                $daysUntil = (int) now()->diffInDays(\Carbon\Carbon::parse($exam->start_date), false);
                $d['next_exam']      = $exam->name;
                $d['next_exam_days'] = max(0, $daysUntil);
            }
        } catch (\Throwable) {}

        // ── Library Overdue ───────────────────────────────────────────────────
        try {
            $d['library_overdue'] = DB::table('book_issues')
                ->where('tenant_id', $tid)->where('status', 'overdue')->where('is_delete', 0)->count();
        } catch (\Throwable) {}

        // ── Notices ───────────────────────────────────────────────────────────
        try {
            $d['active_notices'] = DB::table('notice_boards')
                ->where('tenant_id', $tid)->where('status', 1)->count();
        } catch (\Throwable) {}

        // ── Absent streak students (3+ consecutive days absent) ───────────────
        try {
            $threeDaysAgo = now()->subDays(2)->toDateString();
            $streak = DB::table('student_attendances as sa')
                ->where('sa.tenant_id', $tid)
                ->where('sa.attendance_type', 2)
                ->where('sa.attendance_date', '>=', $threeDaysAgo)
                ->groupBy('sa.student_id')
                ->havingRaw('COUNT(DISTINCT sa.attendance_date) >= 3')
                ->selectRaw('sa.student_id, COUNT(DISTINCT sa.attendance_date) as absent_days')
                ->get();
            $d['streak_absent_count'] = $streak->count();
        } catch (\Throwable) {}

        return $d;
    }

    // ── AI text generation ────────────────────────────────────────────────────

    /**
     * Generate the briefing body text via Groq.
     * Falls back to a plain template if Groq is unavailable.
     */
    private function generateText(array $d): string
    {
        $dataText = $this->buildDataText($d);

        $messages = [
            [
                'role'    => 'system',
                'content' => <<<SYSTEM
                You are Shikshara Copilot writing a morning briefing for the school principal of {$d['school_name']}.

                Write a concise, actionable morning briefing using ONLY the data provided.
                Format rules:
                - Use emoji bullet points (👥 💰 📋 ⚠️ ✅ 📚 🚌 🏠)
                - Maximum 120 words total
                - Lead with the most urgent items first
                - End with one sentence of encouragement
                - Do NOT invent any numbers or names not in the data
                - If attendance data shows 0 (not yet taken), say "Attendance not yet recorded"
                SYSTEM,
            ],
            [
                'role'    => 'user',
                'content' => "Today's school data:\n\n{$dataText}\n\nWrite the morning briefing now.",
            ],
        ];

        try {
            $groq      = new GroqProvider();
            $startedAt = microtime(true);
            $response  = $groq->chat(
                $messages,
                'llama-3.3-70b-versatile',
                220,   // tokens
                0.4,   // temperature — factual, not creative
            );
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($response->success && ! empty(trim($response->content))) {
                // Log tokens so the monthly budget meter stays accurate
                $this->logUsage($response, $durationMs);
                return trim($response->content);
            }
        } catch (\Throwable $e) {
            Log::warning('[MorningBriefing] Groq unavailable, using template fallback', [
                'error' => $e->getMessage(),
            ]);
        }

        // ── Template fallback (no AI needed) ─────────────────────────────────
        return $this->buildTemplateFallback($d);
    }

    /**
     * Flat text representation of the data to feed into the AI.
     */
    private function buildDataText(array $d): string
    {
        $c = $d['currency'];
        $lines = ["School: {$d['school_name']}", "Date: {$d['date']}"];

        if (isset($d['total_students'])) {
            $lines[] = "Total students: {$d['total_students']} | Total staff: {$d['total_staff']}";
        }
        if (isset($d['att_total']) && $d['att_total'] > 0) {
            $lines[] = "Student attendance today: {$d['att_present']} present, {$d['att_absent']} absent ({$d['att_rate']}%)";
        } else {
            $lines[] = "Student attendance today: not yet recorded";
        }
        if (isset($d['teacher_total']) && $d['teacher_total'] > 0) {
            $names = ! empty($d['absent_teacher_names']) ? ' (' . implode(', ', $d['absent_teacher_names']) . ')' : '';
            $lines[] = "Teacher attendance: {$d['teacher_present']} present, {$d['teacher_absent']} absent{$names}";
        }
        if (isset($d['outstanding_fees'])) {
            $lines[] = "Outstanding fees: {$c} " . number_format($d['outstanding_fees'], 2) . " ({$d['outstanding_count']} students)";
            $lines[] = "Overdue fee records: {$d['overdue_count']}";
            $lines[] = "Fees collected this month: {$c} " . number_format($d['fees_collected_month'], 2);
        }
        if (($d['leaves_pending'] ?? 0) > 0)       $lines[] = "Leave requests pending approval: {$d['leaves_pending']}";
        if (($d['enquiries_pending'] ?? 0) > 0)     $lines[] = "New admission enquiries pending: {$d['enquiries_pending']}";
        if (isset($d['next_exam']))                  $lines[] = "Next exam: {$d['next_exam']} in {$d['next_exam_days']} day(s)";
        if (($d['library_overdue'] ?? 0) > 0)       $lines[] = "Library overdue returns: {$d['library_overdue']}";
        if (($d['streak_absent_count'] ?? 0) > 0)   $lines[] = "Students absent 3+ days in a row: {$d['streak_absent_count']}";

        return implode("\n", $lines);
    }

    /**
     * Plain text fallback when Groq is unavailable.
     * Always works — no external calls.
     */
    private function buildTemplateFallback(array $d): string
    {
        $c = $d['currency'];
        $lines = [];

        if (isset($d['att_absent'])) {
            $rate = $d['att_rate'] ? " ({$d['att_rate']}%)" : '';
            $lines[] = "👥 Students: {$d['att_present']} present, {$d['att_absent']} absent{$rate}";
        } elseif (isset($d['total_students'])) {
            $lines[] = "👥 Total students: {$d['total_students']} | Staff: {$d['total_staff']}";
        }

        if (isset($d['teacher_absent']) && $d['teacher_absent'] > 0) {
            $lines[] = "⚠️ {$d['teacher_absent']} teacher(s) absent today";
        }

        if (isset($d['outstanding_fees']) && $d['outstanding_fees'] > 0) {
            $lines[] = "💰 Outstanding fees: {$c} " . number_format($d['outstanding_fees'], 2) . " ({$d['outstanding_count']} students)";
        }
        if (($d['overdue_count'] ?? 0) > 0) {
            $lines[] = "⚠️ {$d['overdue_count']} fee record(s) past due date";
        }
        if (($d['leaves_pending'] ?? 0) > 0) {
            $lines[] = "📋 {$d['leaves_pending']} leave request(s) need approval";
        }
        if (($d['streak_absent_count'] ?? 0) > 0) {
            $lines[] = "🔴 {$d['streak_absent_count']} student(s) absent 3+ days in a row — contact parents";
        }
        if (isset($d['next_exam'])) {
            $lines[] = "📝 {$d['next_exam']} in {$d['next_exam_days']} day(s)";
        }
        if (($d['library_overdue'] ?? 0) > 0) {
            $lines[] = "📚 {$d['library_overdue']} book(s) overdue for return";
        }
        if (($d['enquiries_pending'] ?? 0) > 0) {
            $lines[] = "🎓 {$d['enquiries_pending']} new admission enquiry(ies) pending";
        }

        if (empty($lines)) {
            $lines[] = "✅ All clear — no urgent items today.";
        }

        $lines[] = "\nHave a great day! → Open Dashboard";
        return implode("\n", $lines);
    }

    /**
     * Log the Groq call to AiUsageLog so it counts toward the tenant's
     * monthly token budget (same pool as Copilot, notices, and Smart Triggers).
     */
    private function logUsage(object $response, int $durationMs): void
    {
        try {
            AiUsageLog::create([
                'tenant_id'      => tenant('id'),
                'user_id'        => null, // system-generated, no user
                'feature_key'    => AIFeatures::MORNING_BRIEFING,
                'provider'       => 'groq',
                'model'          => 'llama-3.3-70b-versatile',
                'input_tokens'   => $response->promptTokens     ?? 0,
                'output_tokens'  => $response->completionTokens ?? 0,
                'total_tokens'   => $response->totalTokens()    ?? 0,
                'estimated_cost' => 0.00, // Groq free tier
                'credits_used'   => 0,
                'quality_tier'   => 'basic',
                'duration_ms'    => $durationMs,
                'status'         => 'success',
                'error_message'  => null,
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            // Non-critical — don't break the briefing if logging fails
            Log::warning('[MorningBriefing] Failed to log usage', ['error' => $e->getMessage()]);
        }
    }

    /**
     * One-line plain summary for push/SMS notifications (max 140 chars).
     */
    private function buildSummaryLine(array $d): string
    {
        $parts = [];

        if (isset($d['att_absent']) && $d['att_absent'] > 0) {
            $parts[] = "{$d['att_absent']} absent";
        }
        if (($d['overdue_count'] ?? 0) > 0) {
            $parts[] = "{$d['overdue_count']} fee overdue";
        }
        if (($d['leaves_pending'] ?? 0) > 0) {
            $parts[] = "{$d['leaves_pending']} leaves pending";
        }
        if (($d['streak_absent_count'] ?? 0) > 0) {
            $parts[] = "{$d['streak_absent_count']} streak absent";
        }

        if (empty($parts)) {
            return 'Your school morning briefing is ready. Have a great day!';
        }

        $summary = implode(' · ', $parts);
        return mb_substr("Morning brief: {$summary}", 0, 140);
    }
}
