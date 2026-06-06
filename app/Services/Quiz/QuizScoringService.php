<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizAttemptAnswer;
use App\Models\Quiz\StudentQuestionHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizScoringService
{
    /** Network-latency grace beyond the timer; answers submitted later score 0. */
    private const GRACE_SECONDS = 10;

    public function submit(QuizAttempt $attempt, User $student, array $answers): QuizAttempt
    {
        if ($attempt->is_completed) {
            throw ValidationException::withMessages(['attempt' => 'This attempt has already been submitted.']);
        }

        $attempt->load('questions.question');
        $answerMap = collect($answers)->keyBy('question_id');

        // ── Time-limit enforcement ───────────────────────────────────────────
        // A submission past expires_at + grace is genuinely late: correctness
        // is still recorded (for learning analytics), but it earns ZERO points
        // and is flagged, so the timer is a real rule — not decoration.
        $deadline = $attempt->expires_at?->copy()->addSeconds(self::GRACE_SECONDS);
        $lateBeyondGrace = $deadline && now()->greaterThan($deadline);

        return DB::transaction(function () use ($attempt, $student, $answerMap, $lateBeyondGrace) {
            $correct = 0;
            $score = 0;
            $maxScore = 0;
            $difficultyTotal = 0;
            $questionIds = [];

            foreach ($attempt->questions as $attemptQuestion) {
                $question = $attemptQuestion->question;
                $payload = $answerMap->get($question->id, []);
                $selected = $payload['answer'] ?? null;
                $isCorrect = $this->answersMatch($selected, $question->correct_answer_json);
                $points = $this->pointsForQuestion((int) $question->difficulty_score);
                $maxScore += $points;
                $difficultyTotal += (int) $question->difficulty_score;
                $questionIds[] = $question->id;

                if ($isCorrect) {
                    $correct++;
                }

                // Late attempts earn nothing even for correct answers.
                $awarded = ($isCorrect && ! $lateBeyondGrace) ? $points : 0;
                $score += $awarded;

                QuizAttemptAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    [
                        'selected_answer_json' => ['answer' => $selected],
                        'is_correct' => $isCorrect,
                        'points_awarded' => $awarded,
                        'time_taken' => (int) ($payload['time_taken'] ?? 0),
                    ]
                );

                StudentQuestionHistory::create([
                    'tenant_id' => tenant('id'),
                    'student_id' => $student->id,
                    'question_id' => $question->id,
                    'attempt_id' => $attempt->id,
                    'is_correct' => $isCorrect,
                    'attempted_at' => now(),
                ]);
            }

            // Batch the per-question stats once (answers are all written now).
            $this->refreshQuestionStats($questionIds);

            $accuracy = $attempt->question_count > 0 ? round(($correct / $attempt->question_count) * 100, 2) : 0;
            $flags = $attempt->flags_json ?? [];
            if ($lateBeyondGrace) {
                $flags[] = 'submitted_after_time_limit';
            }

            $attempt->update([
                'score' => $score,
                'max_score' => $maxScore,
                'accuracy' => $accuracy,
                'time_taken' => max(0, now()->diffInSeconds($attempt->started_at)),
                'ended_at' => now(),
                'is_completed' => true,
                'is_flagged' => $lateBeyondGrace || (bool) $attempt->is_flagged,
                'flags_json' => array_values(array_unique($flags)),
            ]);

            app(StudentSkillService::class)->updateAfterAttempt(
                $student,
                $attempt->subject_id,
                (float) $accuracy,
                $attempt->question_count > 0 ? $difficultyTotal / $attempt->question_count : 4
            );

            app(LeaderboardService::class)->record($attempt->fresh(), $student);

            return $attempt->fresh(['questions.question', 'answers']);
        });
    }

    /**
     * Robust answer matching:
     *  - single & multiple-choice (correct/selected may be arrays of keys)
     *  - whitespace-trimmed, case-insensitive comparison
     */
    private function answersMatch(mixed $selected, mixed $correct): bool
    {
        $correctSet = $this->normalizeAnswerSet($correct);
        $selectedSet = $this->normalizeAnswerSet($selected);

        if (empty($correctSet) || empty($selectedSet)) {
            return false;
        }

        // Exact set match (all correct keys chosen, nothing extra).
        return $correctSet === $selectedSet;
    }

    /** Normalize any answer shape to a sorted, upper-cased, trimmed key set. */
    private function normalizeAnswerSet(mixed $value): array
    {
        if (is_array($value)) {
            // Unwrap common wrappers: {answer: ...} / {key: ...}
            if (isset($value['answer'])) {
                $value = $value['answer'];
            } elseif (isset($value['key'])) {
                $value = $value['key'];
            }
        }

        $items = is_array($value) ? $value : [$value];

        $normalized = collect($items)
            ->flatten()
            ->map(fn ($v) => strtoupper(trim((string) $v)))
            ->filter(fn ($v) => $v !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        return $normalized;
    }

    private function pointsForQuestion(int $difficulty): int
    {
        return match (true) {
            $difficulty >= 10 => 5,
            $difficulty >= 9 => 4,
            $difficulty >= 7 => 3,
            $difficulty >= 5 => 2,
            default => 1,
        };
    }

    /**
     * Refresh usage_count + accuracy_rate for all questions in this attempt
     * in a few aggregate queries instead of 2 per question inside the loop.
     */
    private function refreshQuestionStats(array $questionIds): void
    {
        $questionIds = array_values(array_unique($questionIds));
        if (empty($questionIds)) {
            return;
        }

        // One grouped query for totals + correct counts across all questions.
        $stats = QuizAttemptAnswer::whereIn('question_id', $questionIds)
            ->selectRaw('question_id, COUNT(*) as total, SUM(is_correct = 1) as correct')
            ->groupBy('question_id')
            ->get()
            ->keyBy('question_id');

        foreach ($questionIds as $qid) {
            $row = $stats->get($qid);
            $total = (int) ($row->total ?? 0);
            $correct = (int) ($row->correct ?? 0);

            DB::table('quiz_questions')->where('id', $qid)->update([
                'usage_count'   => DB::raw('usage_count + 1'),
                'accuracy_rate' => $total > 0 ? round(($correct / $total) * 100, 2) : null,
                'updated_at'    => now(),
            ]);
        }
    }
}
