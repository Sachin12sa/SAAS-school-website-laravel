<?php

namespace App\Console\Commands;

use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizAttemptAnswer;
use App\Models\Quiz\QuizAttemptQuestion;
use App\Models\Quiz\QuizChapter;
use App\Models\Quiz\QuizLeaderboard;
use App\Models\Quiz\QuizMasterSet;
use App\Models\Quiz\QuizQuestion;
use App\Models\Quiz\QuizTemplate;
use App\Models\Quiz\QuizTopic;
use App\Models\Quiz\StudentQuestionHistory;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\TenantAddon;
use App\Models\User;
use Database\Seeders\QuizTemplateSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SeedQuizDemoData extends Command
{
    protected $signature = 'quiz:seed-demo
        {--tenant= : Tenant id, subdomain, or school name}
        {--classes=8,9,10 : Comma-separated class numbers/names}
        {--subjects=Science,Mathematics,English : Comma-separated subject names}
        {--per-subject=120 : Published questions per class-subject pair}
        {--students=5 : Demo students to ensure per tenant}
        {--attempts=8 : Completed demo attempts per subject, 0 to skip analytics data}';

    protected $description = 'Seed safe local demo data for the quiz add-on: add-on access, curriculum, questions, competitions, students, attempts, and analytics signals.';

    public function handle(): int
    {
        $tenant = $this->resolveTenant();
        if (! $tenant) {
            $this->error('No tenant found. Create a school tenant first, then run this command.');
            return self::FAILURE;
        }

        $tenantId = (string) $tenant->id;
        $classes = collect(explode(',', (string) $this->option('classes')))->map(fn ($v) => trim($v))->filter()->values();
        $subjects = collect(explode(',', (string) $this->option('subjects')))->map(fn ($v) => trim($v))->filter()->values();
        $perSubject = max(60, min(10000, (int) $this->option('per-subject')));
        $studentCount = max(1, min(50, (int) $this->option('students')));
        $attemptsPerSubject = max(0, min(50, (int) $this->option('attempts')));

        if ($classes->isEmpty() || $subjects->isEmpty()) {
            $this->error('Provide at least one class and one subject.');
            return self::FAILURE;
        }

        app(QuizTemplateSeeder::class)->run();

        DB::transaction(function () use ($tenant, $tenantId, $classes, $subjects, $perSubject, $studentCount, $attemptsPerSubject) {
            $this->grantQuizAddon($tenantId);

            $admin = $this->ensureUser($tenantId, 'Quiz Demo Admin', 'admin', 1, null, null, null);
            $teacher = $this->ensureUser($tenantId, 'Quiz Demo Teacher', 'teacher', 2, null, null, null);

            $classRows = $classes->map(fn ($className) => $this->ensureClass($tenantId, $className, $admin->id));
            $subjectRows = $subjects->map(fn ($subjectName) => $this->ensureSubject($tenantId, $subjectName, $admin->id));

            $students = collect(range(1, $studentCount))->map(function (int $index) use ($tenantId, $classRows, $admin) {
                $class = $classRows[($index - 1) % $classRows->count()];
                $section = $this->ensureSection($tenantId, $class->id, 'A', $admin->id);

                return $this->ensureUser(
                    $tenantId,
                    'Quiz Demo Student ' . $index,
                    'student' . $index,
                    3,
                    $class->id,
                    $section->id,
                    $index
                );
            });

            $seededQuestions = 0;
            foreach ($classRows as $class) {
                foreach ($subjectRows as $subject) {
                    $section = $this->ensureSection($tenantId, $class->id, 'A', $admin->id);
                    $this->ensureTeacherTimetable($tenantId, $class->id, $section->id, $subject->id, $teacher->id);
                    DB::table('class_subjects')->updateOrInsert(
                        ['tenant_id' => $tenantId, 'class_id' => $class->id, 'section_id' => $section->id, 'subject_id' => $subject->id],
                        ['status' => 0, 'is_delete' => 0, 'created_by' => $admin->id, 'updated_at' => now(), 'created_at' => now()]
                    );

                    $seededQuestions += $this->seedQuestions($class->id, $subject->id, $perSubject, $admin->id);
                }
            }

            $firstClass = $classRows->first();
            $firstSubject = $subjectRows->first();
            $this->ensureMasterSet($tenantId, $firstClass->id, $firstSubject->id, 'school_competition', 'Demo Weekly School Quiz', 'school', $tenantId, $admin->id);
            $this->ensureMasterSet(null, $firstClass->id, $firstSubject->id, 'global_championship', 'Demo Global Championship', 'global', 'all', $admin->id);

            $seededAttempts = $attemptsPerSubject > 0
                ? $this->seedAttempts($tenant, $students, $subjectRows, $attemptsPerSubject)
                : 0;

            $this->info('Quiz demo data is ready.');
            $this->line("Tenant: {$tenant->name} ({$tenantId})");
            $this->line('Classes: ' . $classRows->pluck('name')->implode(', '));
            $this->line('Subjects: ' . $subjectRows->pluck('name')->implode(', '));
            $this->line("Questions inserted/updated: {$seededQuestions}");
            $this->line("Completed attempts inserted/updated: {$seededAttempts}");
            $this->line('Demo login pattern: quiz-demo-student1@' . $tenant->subdomain . '.test / password');
        });

        return self::SUCCESS;
    }

    private function resolveTenant(): ?Tenant
    {
        $needle = trim((string) $this->option('tenant'));

        if ($needle !== '') {
            return Tenant::query()
                ->where('id', $needle)
                ->orWhere('subdomain', $needle)
                ->orWhere('name', 'like', '%' . $needle . '%')
                ->first();
        }

        return Tenant::query()->where('status', 'active')->first() ?: Tenant::query()->first();
    }

    private function grantQuizAddon(string $tenantId): void
    {
        TenantAddon::updateOrCreate(
            ['tenant_id' => $tenantId, 'addon_slug' => 'quiz_competition'],
            [
                'price_paid' => 0,
                'currency' => 'NPR',
                'starts_at' => now(),
                'expires_at' => null,
                'status' => 'active',
                'payment_method' => 'manual',
                'payment_reference' => 'local-demo',
                'note' => 'Local demo access for quiz testing.',
                'settings' => ['source' => 'quiz:seed-demo'],
            ]
        );
    }

    private function ensureClass(string $tenantId, string $className, int $createdBy): ClassModel
    {
        $name = Str::startsWith(Str::lower($className), 'class ') ? $className : 'Class ' . $className;

        return ClassModel::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenantId, 'name' => $name],
            ['status' => 0, 'is_delete' => 0, 'created_by' => $createdBy]
        );
    }

    private function ensureSection(string $tenantId, int $classId, string $name, int $createdBy): ClassSectionModel
    {
        return ClassSectionModel::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenantId, 'class_id' => $classId, 'name' => $name],
            ['status' => 0, 'is_delete' => 0, 'created_by' => $createdBy]
        );
    }

    private function ensureSubject(string $tenantId, string $subjectName, int $createdBy): Subject
    {
        $code = 'QUIZ-' . Str::upper(Str::slug($subjectName, '-'));

        return Subject::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenantId, 'code' => $code],
            [
                'name' => $subjectName,
                'author' => 'Quiz Demo',
                'type' => 0,
                'subject_type' => null,
                'calculate_marks' => true,
                'status' => 0,
                'is_delete' => 0,
                'created_by' => $createdBy,
            ]
        );
    }

    private function ensureUser(string $tenantId, string $name, string $slug, int $userType, ?int $classId, ?int $sectionId, ?int $roll): User
    {
        $tenant = Tenant::find($tenantId);
        $email = 'quiz-demo-' . $slug . '@' . ($tenant?->subdomain ?: $tenantId) . '.test';

        return User::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenantId, 'email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => 'admin',
                'user_type' => $userType,
                'username' => 'quizdemo' . Str::slug($tenantId, '') . $slug,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'roll_number' => $roll,
                'status' => 0,
                'is_delete' => 0,
            ]
        );
    }

    private function ensureTeacherTimetable(string $tenantId, int $classId, int $sectionId, int $subjectId, int $teacherId): void
    {
        $weekId = (int) DB::table('weeks')->where('name', 'Sunday')->value('id') ?: 1;

        DB::table('class_subject_timetables')->updateOrInsert(
            [
                'tenant_id' => $tenantId,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'subject_id' => $subjectId,
                'week_id' => $weekId,
                'start_time' => '10:00:00',
            ],
            [
                'teacher_id' => $teacherId,
                'end_time' => '10:45:00',
                'room_number' => 'Demo Room',
                'is_break' => false,
                'title' => 'Quiz Demo Class',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function seedQuestions(int $classId, int $subjectId, int $count, int $createdBy): int
    {
        $chapters = collect(range(1, 5))->map(function (int $chapterIndex) use ($classId, $subjectId, $createdBy) {
            return QuizChapter::withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => null, 'class_id' => $classId, 'subject_id' => $subjectId, 'slug' => "demo-chapter-{$chapterIndex}"],
                ['name' => "Demo Chapter {$chapterIndex}", 'sort_order' => $chapterIndex, 'status' => 'active', 'created_by' => $createdBy]
            );
        });

        $topics = $chapters->flatMap(function (QuizChapter $chapter, int $chapterOffset) use ($classId, $subjectId, $createdBy) {
            return collect(range(1, 3))->map(function (int $topicIndex) use ($chapter, $chapterOffset, $classId, $subjectId, $createdBy) {
                $number = ($chapterOffset * 3) + $topicIndex;

                return QuizTopic::withoutGlobalScope('tenant')->updateOrCreate(
                    ['tenant_id' => null, 'class_id' => $classId, 'subject_id' => $subjectId, 'chapter_id' => $chapter->id, 'slug' => "demo-topic-{$number}"],
                    ['name' => "Demo Topic {$number}", 'sort_order' => $topicIndex, 'status' => 'active', 'created_by' => $createdBy]
                );
            });
        })->values();

        for ($i = 1; $i <= $count; $i++) {
            $difficulty = (($i - 1) % 10) + 1;
            $topic = $topics[($i - 1) % $topics->count()];
            $chapter = $chapters->firstWhere('id', $topic->chapter_id);
            $text = "Demo quiz question {$i} for class {$classId}, subject {$subjectId}, difficulty {$difficulty}.";

            QuizQuestion::withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => null, 'class_id' => $classId, 'subject_id' => $subjectId, 'question_text' => $text],
                [
                    'tenant_id' => null,
                    'school_id' => null,
                    'chapter_id' => $chapter?->id,
                    'topic_id' => $topic->id,
                    'difficulty_score' => $difficulty,
                    'question_type' => 'mcq',
                    'question_html' => null,
                    'options_json' => $this->optionsFor($i),
                    'correct_answer_json' => ['key' => 'A'],
                    'explanation' => 'Demo explanation: option A is marked correct for predictable local testing.',
                    'hint' => 'This is seeded demo content.',
                    'estimated_time' => max(30, 75 - ($difficulty * 3)),
                    'points' => $difficulty >= 9 ? 4 : ($difficulty >= 7 ? 3 : ($difficulty >= 5 ? 2 : 1)),
                    'language' => 'en',
                    'status' => 'published',
                    'visibility' => 'global',
                    'usage_count' => 0,
                    'accuracy_rate' => null,
                    'report_count' => 0,
                    'quality_score' => 80 - $difficulty,
                    'created_by' => $createdBy,
                    'approved_by' => $createdBy,
                    'approved_at' => now(),
                ]
            );
        }

        return $count;
    }

    private function optionsFor(int $index): array
    {
        return [
            ['key' => 'A', 'text' => "Correct demo answer {$index}"],
            ['key' => 'B', 'text' => "Close distractor {$index}"],
            ['key' => 'C', 'text' => "Common mistake {$index}"],
            ['key' => 'D', 'text' => "Unrelated option {$index}"],
        ];
    }

    private function ensureMasterSet(?string $tenantId, int $classId, int $subjectId, string $mode, string $title, string $scope, string $scopeId, int $createdBy): void
    {
        $template = QuizTemplate::withoutGlobalScope('tenant')->where('mode', $mode)->where('is_active', true)->first();
        if (! $template) {
            return;
        }

        $masterSet = QuizMasterSet::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenantId, 'mode' => $mode, 'title' => $title, 'class_id' => $classId, 'subject_id' => $subjectId],
            [
                'template_id' => $template->id,
                'scope' => $scope,
                'scope_id' => $scopeId,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addWeek(),
                'status' => 'published',
                'created_by' => $createdBy,
            ]
        );

        $questionIds = QuizQuestion::withoutGlobalScope('tenant')
            ->published()
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->orderBy('difficulty_score')
            ->limit((int) $template->question_count)
            ->pluck('id')
            ->values();

        foreach ($questionIds as $index => $questionId) {
            DB::table('quiz_master_set_questions')->updateOrInsert(
                ['master_set_id' => $masterSet->id, 'question_id' => $questionId],
                ['position' => $index + 1, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    private function seedAttempts(Tenant $tenant, $students, $subjects, int $attemptsPerSubject): int
    {
        $template = QuizTemplate::withoutGlobalScope('tenant')
            ->where('mode', 'practice')
            ->where('question_count', 20)
            ->first();

        if (! $template) {
            return 0;
        }

        $inserted = 0;
        foreach ($subjects as $subject) {
            foreach (range(1, $attemptsPerSubject) as $attemptIndex) {
                $student = $students[($attemptIndex - 1) % $students->count()];
                $questions = QuizQuestion::withoutGlobalScope('tenant')
                    ->published()
                    ->where('class_id', $student->class_id)
                    ->where('subject_id', $subject->id)
                    ->orderBy('difficulty_score')
                    ->limit(20)
                    ->get();

                if ($questions->count() < 20) {
                    continue;
                }

                $startedAt = now()->subDays($attemptIndex)->subMinutes(25);
                $attempt = QuizAttempt::withoutGlobalScope('tenant')->updateOrCreate(
                    [
                        'tenant_id' => (string) $tenant->id,
                        'student_id' => $student->id,
                        'quiz_mode' => 'practice',
                        'subject_id' => $subject->id,
                        'started_at' => $startedAt,
                    ],
                    [
                        'template_id' => $template->id,
                        'class_id' => $student->class_id,
                        'question_count' => 20,
                        'max_score' => 40,
                        'time_taken' => 900 + ($attemptIndex * 9),
                        'ended_at' => $startedAt->copy()->addMinutes(18),
                        'expires_at' => $startedAt->copy()->addMinutes(20),
                        'is_completed' => true,
                        'is_flagged' => $attemptIndex % 9 === 0,
                        'flags_json' => $attemptIndex % 9 === 0 ? ['demo_fast_completion'] : [],
                        'ip_address' => '127.0.0.1',
                        'user_agent' => 'Quiz demo seeder',
                    ]
                );

                [$score, $maxScore, $correct] = $this->seedAttemptAnswers($attempt, $questions, $attemptIndex);
                $accuracy = round(($correct / 20) * 100, 2);
                $attempt->update(['score' => $score, 'max_score' => $maxScore, 'accuracy' => $accuracy]);
                $this->upsertLeaderboard($tenant, $student, $attempt);
                $inserted++;
            }
        }

        $this->rankSchoolLeaderboard((string) $tenant->id);

        return $inserted;
    }

    private function seedAttemptAnswers(QuizAttempt $attempt, $questions, int $attemptIndex): array
    {
        $score = 0;
        $maxScore = 0;
        $correct = 0;

        foreach ($questions->values() as $position => $question) {
            $isCorrect = (($position + $attemptIndex) % 5) !== 0;
            $points = $question->difficulty_score >= 9 ? 4 : ($question->difficulty_score >= 7 ? 3 : ($question->difficulty_score >= 5 ? 2 : 1));
            $maxScore += $points;

            if ($isCorrect) {
                $score += $points;
                $correct++;
            }

            QuizAttemptQuestion::updateOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                ['position' => $position + 1, 'options_json' => $question->options_json, 'option_order_json' => ['A', 'B', 'C', 'D']]
            );

            QuizAttemptAnswer::updateOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                [
                    'selected_answer_json' => ['answer' => $isCorrect ? 'A' : 'B'],
                    'is_correct' => $isCorrect,
                    'points_awarded' => $isCorrect ? $points : 0,
                    'time_taken' => 30 + (($position + $attemptIndex) % 25),
                ]
            );

            StudentQuestionHistory::updateOrCreate(
                ['tenant_id' => $attempt->tenant_id, 'student_id' => $attempt->student_id, 'question_id' => $question->id, 'attempt_id' => $attempt->id],
                ['is_correct' => $isCorrect, 'attempted_at' => $attempt->ended_at ?: now()]
            );

            $this->refreshQuestionStats((int) $question->id);
        }

        return [$score, $maxScore, $correct];
    }

    private function refreshQuestionStats(int $questionId): void
    {
        $total = QuizAttemptAnswer::where('question_id', $questionId)->count();
        $correct = QuizAttemptAnswer::where('question_id', $questionId)->where('is_correct', true)->count();

        DB::table('quiz_questions')
            ->where('id', $questionId)
            ->update([
                'usage_count' => $total,
                'accuracy_rate' => $total > 0 ? round(($correct / $total) * 100, 2) : null,
                'updated_at' => now(),
            ]);
    }

    private function upsertLeaderboard(Tenant $tenant, User $student, QuizAttempt $attempt): void
    {
        QuizLeaderboard::withoutGlobalScope('tenant')->updateOrCreate(
            ['scope' => 'school', 'scope_id' => (string) $tenant->id, 'period_key' => now()->format('o-\WW'), 'student_id' => $student->id],
            [
                'tenant_id' => (string) $tenant->id,
                'attempt_id' => $attempt->id,
                'score' => $attempt->score,
                'accuracy' => $attempt->accuracy,
                'time_taken' => $attempt->time_taken,
                'rank' => null,
                'public_snapshot_json' => [
                    'student_name' => $student->name,
                    'school_name' => $tenant->name,
                ],
            ]
        );
    }

    private function rankSchoolLeaderboard(string $tenantId): void
    {
        $periodKey = now()->format('o-\WW');
        $rows = QuizLeaderboard::withoutGlobalScope('tenant')
            ->where('scope', 'school')
            ->where('scope_id', $tenantId)
            ->where('period_key', $periodKey)
            ->orderByDesc('score')
            ->orderByDesc('accuracy')
            ->orderBy('time_taken')
            ->get();

        foreach ($rows as $index => $row) {
            $row->update(['rank' => $index + 1]);
        }
    }
}
