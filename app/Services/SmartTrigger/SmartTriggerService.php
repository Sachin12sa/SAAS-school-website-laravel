<?php

namespace App\Services\SmartTrigger;

use App\Models\SmartTrigger;
use App\Models\SmartTriggerDraft;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\StudentFee;
use App\Services\AI\AIFeatures;
use App\Services\AI\Providers\GroqProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Smart Trigger Evaluation Service.
 *
 * Evaluates a SmartTrigger rule against all students for the current tenant
 * and creates SmartTriggerDraft records for any matches.
 *
 * Called by: EvaluateSmartTriggers artisan command (daily at 07:00)
 *
 * Deduplication: no new draft is created if a pending/sent draft already
 * exists for the same trigger+student within the last 7 days.
 */
class SmartTriggerService
{
    /** Max turns of history kept per session for drafting (not used here, but consistent). */
    private const DEDUP_WINDOW_DAYS = 7;

    public function __construct(
        private readonly GroqProvider $groq,
    ) {}

    // ── Public entry point ────────────────────────────────────────────────────

    /**
     * Evaluate a single SmartTrigger for the current tenant context.
     * Returns the number of new drafts created.
     */
    public function evaluateTrigger(SmartTrigger $trigger): int
    {
        return match ($trigger->trigger_type) {
            'absence_streak'  => $this->evaluateAbsenceStreak($trigger),
            'fee_overdue'     => $this->evaluateFeeOverdue($trigger),
            'attendance_low'  => $this->evaluateAttendanceLow($trigger),
            default           => 0,
        };
    }

    // ── Evaluators ────────────────────────────────────────────────────────────

    /**
     * Absence streak: student absent N consecutive school days.
     *
     * Looks at the student's N most recent attendance records.
     * If ALL of them are Absent (type=2), the trigger fires.
     */
    private function evaluateAbsenceStreak(SmartTrigger $trigger): int
    {
        $n       = (int) ($trigger->conditions['consecutive_days'] ?? 3);
        $created = 0;

        // Get all active students for this tenant
        $students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->select('id', 'name', 'last_name', 'class_id')
            ->get();

        foreach ($students as $student) {
            // Fetch the N most recent attendance records
            $recentAttendances = DB::table('student_attendances')
                ->where('student_id', $student->id)
                ->orderByDesc('attendance_date')
                ->limit($n)
                ->pluck('attendance_type')
                ->toArray();

            // Need exactly N records and all must be Absent (type 2)
            if (count($recentAttendances) < $n) {
                continue;
            }

            $allAbsent = collect($recentAttendances)->every(fn ($t) => (int) $t === 2);

            if (! $allAbsent) {
                continue;
            }

            // Get absent dates for context
            $absentDates = DB::table('student_attendances')
                ->where('student_id', $student->id)
                ->orderByDesc('attendance_date')
                ->limit($n)
                ->pluck('attendance_date')
                ->toArray();

            $context = [
                'absent_dates' => $absentDates,
                'days'         => $n,
            ];

            $created += $this->createDraftIfNeeded($trigger, $student, $context);
        }

        return $created;
    }

    /**
     * Fee overdue: a student has an unpaid fee N days past its due date.
     */
    private function evaluateFeeOverdue(SmartTrigger $trigger): int
    {
        $n       = (int) ($trigger->conditions['days_overdue'] ?? 7);
        $cutoff  = now()->subDays($n)->toDateString();
        $created = 0;

        // Fetch distinct student IDs with overdue fees
        $overdueStudentIds = StudentFee::where('is_delete', 0)
            ->where('status', '!=', 'paid')
            ->whereNotNull('due_date')
            ->where('due_date', '<=', $cutoff)
            ->pluck('student_id')
            ->unique();

        foreach ($overdueStudentIds as $studentId) {
            $student = User::where('user_type', 3)
                ->where('is_delete', 0)
                ->find($studentId);

            if (! $student) {
                continue;
            }

            // Get the worst overdue fee for context
            $fee = StudentFee::where('student_id', $studentId)
                ->where('is_delete', 0)
                ->where('status', '!=', 'paid')
                ->whereNotNull('due_date')
                ->where('due_date', '<=', $cutoff)
                ->orderBy('due_date')
                ->first();

            $daysOverdue = $fee
                ? now()->diffInDays(\Carbon\Carbon::parse($fee->due_date))
                : $n;

            $context = [
                'due_date'    => $fee?->due_date,
                'amount'      => (float) ($fee?->final_amount ?? 0),
                'paid_amount' => (float) ($fee?->paid_amount ?? 0),
                'days_overdue'=> (int) $daysOverdue,
            ];

            $created += $this->createDraftIfNeeded($trigger, $student, $context);
        }

        return $created;
    }

    /**
     * Low attendance: student's present% this calendar month < threshold.
     */
    private function evaluateAttendanceLow(SmartTrigger $trigger): int
    {
        $threshold = (int) ($trigger->conditions['threshold_pct'] ?? 75);
        $created   = 0;

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd   = now()->toDateString();

        $students = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->select('id', 'name', 'last_name', 'class_id')
            ->get();

        foreach ($students as $student) {
            $total = DB::table('student_attendances')
                ->where('student_id', $student->id)
                ->whereBetween('attendance_date', [$monthStart, $monthEnd])
                ->count();

            if ($total < 5) {
                // Not enough data this month yet — skip
                continue;
            }

            $present = DB::table('student_attendances')
                ->where('student_id', $student->id)
                ->whereBetween('attendance_date', [$monthStart, $monthEnd])
                ->where('attendance_type', 1) // 1=Present
                ->count();

            $pct = (int) round($present / $total * 100);

            if ($pct >= $threshold) {
                continue;
            }

            $context = [
                'month_pct'     => $pct,
                'threshold_pct' => $threshold,
                'present'       => $present,
                'total'         => $total,
                'month'         => now()->format('F Y'),
            ];

            $created += $this->createDraftIfNeeded($trigger, $student, $context);
        }

        return $created;
    }

    // ── Draft creation ────────────────────────────────────────────────────────

    /**
     * Create a draft for a student if not already drafted recently.
     * Returns 1 if draft created, 0 if skipped.
     */
    private function createDraftIfNeeded(SmartTrigger $trigger, User $student, array $context): int
    {
        // Dedup: skip if a pending/sent draft exists in last DEDUP_WINDOW_DAYS
        $exists = SmartTriggerDraft::where('trigger_id', $trigger->id)
            ->where('student_id', $student->id)
            ->whereIn('status', ['pending', 'sent'])
            ->where('created_at', '>=', now()->subDays(self::DEDUP_WINDOW_DAYS))
            ->exists();

        if ($exists) {
            return 0;
        }

        // Find the first parent linked to this student
        $parent = $student->parents()
            ->where('is_delete', 0)
            ->first();

        $recipientName  = $parent
            ? trim($parent->name . ' ' . ($parent->last_name ?? ''))
            : trim($student->name . ' ' . ($student->last_name ?? ''));

        $recipientPhone = $parent?->mobile_number ?? $student->mobile_number ?? null;

        // Draft the message
        $message = $this->draftMessage($trigger, $student, $parent, $context);

        SmartTriggerDraft::create([
            'tenant_id'        => $trigger->tenant_id,
            'trigger_id'       => $trigger->id,
            'student_id'       => $student->id,
            'parent_id'        => $parent?->id,
            'recipient_name'   => $recipientName,
            'recipient_phone'  => $recipientPhone,
            'drafted_message'  => $message,
            'channel'          => $trigger->message_channel,
            'status'           => 'pending',
            'trigger_data'     => $context,
        ]);

        return 1;
    }

    /**
     * Use Groq to draft a personalised message.
     * Falls back to a hard-coded template if Groq fails.
     */
    private function draftMessage(SmartTrigger $trigger, User $student, ?User $parent, array $context): string
    {
        $schoolName   = SiteSetting::get('school_name', 'the school');
        $studentName  = trim($student->name . ' ' . ($student->last_name ?? ''));
        $parentName   = $parent ? trim($parent->name . ' ' . ($parent->last_name ?? '')) : 'Parent/Guardian';
        $channel      = $trigger->message_channel;
        $tone         = $trigger->message_tone;

        $toneHint = match ($tone) {
            'gentle' => 'warm, caring, and encouraging',
            'formal' => 'formal and professional',
            'urgent' => 'urgent and clear, emphasising the need for immediate action',
            default  => 'warm and professional',
        };

        $channelHint = $channel === 'sms'
            ? 'Keep it under 160 characters for SMS. Be concise.'
            : 'Write 2-3 short paragraphs suitable for an email.';

        $contextDesc = match ($trigger->trigger_type) {
            'absence_streak' => "The student has been absent for {$context['days']} consecutive school days.",
            'fee_overdue'    => "The student has a fee of NPR " . number_format($context['amount'] ?? 0, 2) . " that is {$context['days_overdue']} days overdue (due date: {$context['due_date']}).",
            'attendance_low' => "The student's attendance this month is only {$context['month_pct']}%, which is below the {$context['threshold_pct']}% threshold.",
            default          => 'A trigger condition has been met.',
        };

        $messages = [
            [
                'role'    => 'system',
                'content' => <<<SYSTEM
                You are writing a message on behalf of {$schoolName}.
                Tone: {$toneHint}.
                {$channelHint}
                Address the parent/guardian by name. Use actual student name — no placeholder brackets.
                Do not include subject lines or greetings like "Dear Sir/Madam" in SMS.
                Plain text only, no markdown.
                SYSTEM,
            ],
            [
                'role'    => 'user',
                'content' => "Write a message to {$parentName} about their child {$studentName}. {$contextDesc} The school name is {$schoolName}.",
            ],
        ];

        try {
            $response = $this->groq->chat(
                messages:    $messages,
                model:       AIFeatures::DEFAULT_MODELS['groq'],
                maxTokens:   200,
                temperature: 0.4,
            );

            if ($response->success && ! empty(trim($response->content))) {
                return trim($response->content);
            }
        } catch (\Throwable $e) {
            Log::warning('SmartTriggerService: Groq draft failed, using fallback', [
                'trigger_id' => $trigger->id,
                'student_id' => $student->id,
                'error'      => $e->getMessage(),
            ]);
        }

        // ── Fallback template ────────────────────────────────────────────────
        return match ($trigger->trigger_type) {
            'absence_streak' => "Dear {$parentName}, this is a notice from {$schoolName}. Your child {$studentName} has been absent for {$context['days']} consecutive days. Please contact the school at your earliest convenience.",
            'fee_overdue'    => "Dear {$parentName}, a friendly reminder from {$schoolName}: your child {$studentName}'s fee payment is overdue by {$context['days_overdue']} days. Kindly clear the outstanding amount at the earliest.",
            'attendance_low' => "Dear {$parentName}, this is to inform you that {$studentName}'s attendance for {$context['month']} is {$context['month_pct']}%, below our {$context['threshold_pct']}% requirement. Please ensure regular attendance.",
            default          => "Dear {$parentName}, this is an automated reminder from {$schoolName} regarding your child {$studentName}. Please contact the school office for details.",
        };
    }
}
