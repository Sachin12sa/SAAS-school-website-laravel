<?php

namespace App\Services\SmartTrigger;

use App\Models\AiUsageLog;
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
            'absence_streak'       => $this->evaluateAbsenceStreak($trigger),
            'fee_overdue'          => $this->evaluateFeeOverdue($trigger),
            'attendance_low'       => $this->evaluateAttendanceLow($trigger),
            // Audit C8: new trigger types
            'exam_below_threshold' => $this->evaluateExamBelowThreshold($trigger),
            'birthday'             => $this->evaluateBirthday($trigger),
            'library_overdue'      => $this->evaluateLibraryOverdue($trigger),
            default                => 0,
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

        // Audit C6 FIX: use chunkById instead of ->get() to avoid loading
        // all students into memory at once (could be 1000+ for large schools)
        User::where('user_type', 3)
            ->where('is_delete', 0)
            ->select('id', 'name', 'last_name', 'class_id', 'mobile_number')
            ->chunkById(100, function ($students) use ($trigger, $n, &$created) {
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
        }); // end chunkById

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

        // Audit C6 FIX: chunk instead of loading all students at once
        User::where('user_type', 3)
            ->where('is_delete', 0)
            ->select('id', 'name', 'last_name', 'class_id', 'mobile_number')
            ->chunkById(100, function ($students) use ($trigger, $threshold, $monthStart, $monthEnd, &$created) {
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
        }); // end chunkById

        return $created;
    }

    // ── New trigger types (Audit C8) ─────────────────────────────────────────

    /**
     * Exam below threshold: student scored below N% in the most recent exam.
     */
    private function evaluateExamBelowThreshold(SmartTrigger $trigger): int
    {
        $threshold = (int) ($trigger->conditions['threshold_pct'] ?? 40);
        $created   = 0;

        // Get recent marks below threshold
        $lowMarks = DB::table('marks_registers as mr')
            ->join('users as u', 'u.id', '=', 'mr.student_id')
            ->where('u.user_type', 3)
            ->where('u.is_delete', 0)
            ->whereRaw('(mr.marks / mr.full_marks * 100) < ?', [$threshold])
            ->whereNotNull('mr.marks')
            ->where('mr.marks', '>', 0)
            ->orderByDesc('mr.created_at')
            ->select('mr.student_id', 'mr.marks', 'mr.full_marks', 'mr.exam_id',
                     'u.name', 'u.last_name', 'u.class_id', 'u.mobile_number')
            ->get()
            ->unique('student_id');

        foreach ($lowMarks as $row) {
            $student = (object) ['id' => $row->student_id, 'name' => $row->name,
                'last_name' => $row->last_name, 'class_id' => $row->class_id,
                'mobile_number' => $row->mobile_number];

            $pct     = $row->full_marks > 0 ? round($row->marks / $row->full_marks * 100) : 0;
            $context = ['marks' => $row->marks, 'full_marks' => $row->full_marks,
                        'pct' => $pct, 'threshold_pct' => $threshold];

            $created += $this->createDraftIfNeeded($trigger, $student, $context);
        }

        return $created;
    }

    /**
     * Birthday: send a birthday wish on the student's birthday.
     */
    private function evaluateBirthday(SmartTrigger $trigger): int
    {
        $created = 0;
        $today   = now()->format('m-d'); // month-day only

        User::where('user_type', 3)
            ->where('is_delete', 0)
            ->whereNotNull('date_of_birth')
            ->whereRaw("DATE_FORMAT(date_of_birth, '%m-%d') = ?", [$today])
            ->select('id', 'name', 'last_name', 'class_id', 'mobile_number', 'date_of_birth')
            ->chunkById(50, function ($students) use ($trigger, &$created) {
                foreach ($students as $student) {
                    $age     = now()->diffInYears(\Carbon\Carbon::parse($student->date_of_birth));
                    $context = ['birthday' => now()->format('d M Y'), 'age' => $age];
                    $created += $this->createDraftIfNeeded($trigger, $student, $context);
                }
            });

        return $created;
    }

    /**
     * Library overdue: student has a book return that is N days past due.
     */
    private function evaluateLibraryOverdue(SmartTrigger $trigger): int
    {
        $n       = (int) ($trigger->conditions['days_overdue'] ?? 7);
        $cutoff  = now()->subDays($n)->toDateString();
        $created = 0;

        $overdueIssues = DB::table('book_issues as bi')
            ->join('users as u', 'u.id', '=', 'bi.student_id')
            ->where('u.user_type', 3)
            ->where('u.is_delete', 0)
            ->where('bi.return_status', '!=', 'returned')
            ->where('bi.due_date', '<=', $cutoff)
            ->select('bi.student_id', 'bi.due_date', 'u.name', 'u.last_name',
                     'u.class_id', 'u.mobile_number')
            ->get()
            ->unique('student_id');

        foreach ($overdueIssues as $row) {
            $student     = (object) ['id' => $row->student_id, 'name' => $row->name,
                'last_name' => $row->last_name, 'class_id' => $row->class_id,
                'mobile_number' => $row->mobile_number];
            $daysOverdue = now()->diffInDays(\Carbon\Carbon::parse($row->due_date));
            $context     = ['due_date' => $row->due_date, 'days_overdue' => $daysOverdue];
            $created    += $this->createDraftIfNeeded($trigger, $student, $context);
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
            'absence_streak'       => "The student has been absent for {$context['days']} consecutive school days.",
            'fee_overdue'          => "The student has a fee of NPR " . number_format($context['amount'] ?? 0, 2) . " that is {$context['days_overdue']} days overdue (due date: {$context['due_date']}).",
            'attendance_low'       => "The student's attendance this month is only {$context['month_pct']}%, which is below the {$context['threshold_pct']}% threshold.",
            'exam_below_threshold' => "The student scored {$context['pct']}% in their recent exam, which is below the {$context['threshold_pct']}% passing threshold.",
            'birthday'             => "Today is the student's birthday ({$context['birthday']}). Send a warm birthday greeting.",
            'library_overdue'      => "The student has a library book that is {$context['days_overdue']} days overdue (due date: {$context['due_date']}).",
            default                => 'A trigger condition has been met.',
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
            $startedAt = microtime(true);
            $response  = $this->groq->chat(
                messages:    $messages,
                model:       AIFeatures::DEFAULT_MODELS['groq'],
                maxTokens:   200,
                temperature: 0.4,
            );
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($response->success && ! empty(trim($response->content))) {
                // Log to AiUsageLog so this deducts from the tenant's monthly token budget
                try {
                    AiUsageLog::create([
                        'tenant_id'      => tenant('id'),
                        'user_id'        => null,
                        'feature_key'    => AIFeatures::SMART_TRIGGER,
                        'provider'       => 'groq',
                        'model'          => AIFeatures::DEFAULT_MODELS['groq'],
                        'input_tokens'   => $response->promptTokens     ?? 0,
                        'output_tokens'  => $response->completionTokens ?? 0,
                        'total_tokens'   => $response->totalTokens()    ?? 0,
                        'estimated_cost' => 0.00,
                        'credits_used'   => 0,
                        'quality_tier'   => 'basic',
                        'duration_ms'    => $durationMs,
                        'status'         => 'success',
                        'error_message'  => null,
                        'created_at'     => now(),
                    ]);
                } catch (\Throwable) {}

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
            'absence_streak'       => "Dear {$parentName}, this is a notice from {$schoolName}. Your child {$studentName} has been absent for {$context['days']} consecutive days. Please contact the school at your earliest convenience.",
            'fee_overdue'          => "Dear {$parentName}, a friendly reminder from {$schoolName}: your child {$studentName}'s fee payment is overdue by {$context['days_overdue']} days. Kindly clear the outstanding amount at the earliest.",
            'attendance_low'       => "Dear {$parentName}, this is to inform you that {$studentName}'s attendance for {$context['month']} is {$context['month_pct']}%, below our {$context['threshold_pct']}% requirement. Please ensure regular attendance.",
            'exam_below_threshold' => "Dear {$parentName}, we wish to inform you that {$studentName} scored {$context['pct']}% in the recent examination, which is below the passing threshold. Kindly arrange extra support and contact the school.",
            'birthday'             => "Happy Birthday, {$studentName}! 🎂 Wishing you a wonderful day filled with joy and laughter. From everyone at {$schoolName}.",
            'library_overdue'      => "Dear {$parentName}, this is a reminder from {$schoolName}'s library. Your child {$studentName} has a book return that is {$context['days_overdue']} days overdue. Kindly ensure the book is returned at the earliest.",
            default                => "Dear {$parentName}, this is an automated reminder from {$schoolName} regarding your child {$studentName}. Please contact the school office for details.",
        };
    }
}
