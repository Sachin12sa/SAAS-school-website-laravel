<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizAttemptQuestion;
use App\Models\Quiz\QuizMasterSet;
use App\Models\Quiz\QuizQuestion;
use App\Models\Quiz\QuizTemplate;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class QuizAttemptService
{
    public function assertAttemptLimit(User $student, QuizTemplate $template, ?QuizMasterSet $masterSet = null): void
    {
        $status = $this->attemptLimitStatus($student, $template, $masterSet);

        if ($status['reached']) {
            throw ValidationException::withMessages([
                'attempt' => $status['message'],
            ]);
        }
    }

    public function attemptLimitStatus(User $student, QuizTemplate $template, ?QuizMasterSet $masterSet = null): array
    {
        $query = QuizAttempt::where('student_id', $student->id)
            ->where('quiz_mode', $template->mode);

        $resetAt = null;
        $timezone = $this->schoolTimezone();
        $localNow = now($timezone);

        if ($masterSet) {
            $query->where('master_set_id', $masterSet->id);
        } elseif ($template->attempt_window === 'day') {
            $start = $localNow->copy()->startOfDay();
            $end = $localNow->copy()->endOfDay();
            $query->whereBetween('created_at', [
                $start->copy()->timezone('UTC'),
                $end->copy()->timezone('UTC'),
            ]);
            $resetAt = $localNow->copy()->addDay()->startOfDay();
        } elseif ($template->attempt_window === 'week') {
            $start = $localNow->copy()->startOfWeek();
            $end = $localNow->copy()->endOfWeek();
            $query->whereBetween('created_at', [
                $start->copy()->timezone('UTC'),
                $end->copy()->timezone('UTC'),
            ]);
            $resetAt = $localNow->copy()->addWeek()->startOfWeek();
        }

        $used = $query->count();
        $limit = max(0, (int) $template->attempt_limit);
        $remaining = max(0, $limit - $used);
        $reached = $limit > 0 && $used >= $limit;

        return [
            'limit' => $limit,
            'used' => $used,
            'remaining' => $remaining,
            'window' => $template->attempt_window,
            'reset_at' => $resetAt?->toIso8601String(),
            'reached' => $reached,
            'message' => $this->attemptLimitMessage($template, $reached, $remaining, $resetAt),
        ];
    }

    private function attemptLimitMessage(QuizTemplate $template, bool $reached, int $remaining, $resetAt): string
    {
        $label = str($template->mode)->replace('_', ' ')->headline()->toString();

        if (! $reached) {
            return $remaining === 1
                ? "You have 1 {$label} attempt left."
                : "You have {$remaining} {$label} attempts left.";
        }

        if ($resetAt) {
            return "{$label} limit reached. Try again after {$resetAt->format('M j, Y g:i A')}.";
        }

        return "{$label} limit reached.";
    }

    private function schoolTimezone(): string
    {
        $timezone = tenant() ? SiteSetting::get('timezone', 'Asia/Kathmandu') : config('app.timezone', 'Asia/Kathmandu');

        return in_array($timezone, timezone_identifiers_list(), true)
            ? $timezone
            : 'Asia/Kathmandu';
    }

    public function create(User $student, QuizTemplate $template, Collection $questions, ?QuizMasterSet $masterSet = null, ?int $subjectId = null, ?int $classId = null): QuizAttempt
    {
        // Serialize concurrent attempt-creation per student+mode so two rapid
        // requests can't both slip past the attempt limit (check-then-act race).
        $lockKey = 'quiz:attempt-create:' . tenant('id') . ':' . $student->id . ':' . $template->mode . ':' . ($masterSet?->id ?? 'free');
        $lock = Cache::lock($lockKey, 15);

        try {
            $lock->block(8); // wait up to 8s for a concurrent create to finish

            // Authoritative limit re-check INSIDE the lock.
            $this->assertAttemptLimit($student, $template, $masterSet);

            return $this->persistAttempt($student, $template, $questions, $masterSet, $subjectId, $classId);
        } finally {
            optional($lock)->release();
        }
    }

    private function persistAttempt(User $student, QuizTemplate $template, Collection $questions, ?QuizMasterSet $masterSet, ?int $subjectId, ?int $classId): QuizAttempt
    {
        $timeLimit = $template->time_limit_seconds ?: (($template->time_per_question ?: 60) * $questions->count());

        $attempt = QuizAttempt::create([
            'tenant_id' => tenant('id'),
            'student_id' => $student->id,
            'school_id' => null,
            'quiz_mode' => $template->mode,
            'template_id' => $template->id,
            'master_set_id' => $masterSet?->id,
            'class_id' => $masterSet?->class_id ?: $classId ?: $student->class_id,
            'subject_id' => $masterSet?->subject_id ?: $subjectId,
            'question_count' => $questions->count(),
            'started_at' => now(),
            'expires_at' => now()->addSeconds($timeLimit),
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 1000),
        ]);

        $questions->values()->each(function (QuizQuestion $question, int $index) use ($attempt) {
            $options = collect($question->options_json ?? [])->shuffle()->values()->all();

            QuizAttemptQuestion::create([
                'attempt_id' => $attempt->id,
                'question_id' => $question->id,
                'position' => $index + 1,
                'options_json' => $options,
                'option_order_json' => collect($options)->pluck('key')->filter()->values()->all(),
            ]);
        });

        return $attempt->load('questions.question');
    }

    public function assertOwnAttempt(QuizAttempt $attempt, User $student): void
    {
        if ((int) $attempt->student_id !== (int) $student->id) {
            abort(403, 'You cannot access another student attempt.');
        }
    }
}
