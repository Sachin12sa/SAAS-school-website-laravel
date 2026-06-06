<?php

namespace App\Http\Controllers\Tenant\SMS\Api\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizAttemptAnswer;
use App\Models\Quiz\QuizLeaderboard;
use App\Models\Quiz\QuizMasterSet;
use App\Models\Quiz\QuizQuestion;
use App\Models\Quiz\QuizTemplate;
use App\Models\TenantAddon;
use App\Services\Quiz\AntiCheatService;
use App\Services\Quiz\QuestionSelectionService;
use App\Services\Quiz\QuizAttemptService;
use App\Services\Quiz\QuizGradeService;
use App\Services\Quiz\QuizRuleService;
use App\Services\Quiz\QuizScoringService;
use App\Services\Quiz\QuizSubjectCatalogService;
use App\Services\Quiz\StudentSkillService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class QuizController extends Controller
{
    public function templates()
    {
        return response()->json([
            'data' => QuizTemplate::withoutGlobalScope('tenant')
                ->where(function ($query) {
                    $query->whereNull('tenant_id')->orWhere('tenant_id', tenant('id'));
                })
                ->where('is_active', true)
                ->orderBy('mode')
                ->orderBy('question_count')
                ->get(),
        ]);
    }

    public function subjects(
        Request $request,
        QuizGradeService $grades,
        QuizSubjectCatalogService $subjects,
        QuizAttemptService $attempts
    )
    {
        $student = $request->user();
        $this->assertStudent($student);
        $quizGrade = $grades->normalizeStudent($student);
        abort_if(! $quizGrade, 422, 'Student class must map to Grade 1-10 before starting a quiz.');

        $practiceLimits = QuizTemplate::withoutGlobalScope('tenant')
            ->where(function ($query) {
                $query->whereNull('tenant_id')->orWhere('tenant_id', tenant('id'));
            })
            ->where('mode', QuizRuleService::MODE_PRACTICE)
            ->where('is_active', true)
            ->orderBy('question_count')
            ->get()
            ->mapWithKeys(fn (QuizTemplate $template) => [
                (string) $template->question_count => $attempts->attemptLimitStatus($student, $template),
            ]);

        return response()->json([
            'data' => [
                'grade' => $quizGrade,
                'subjects' => $subjects->options($quizGrade)->values(),
                'limits' => [
                    'practice' => $practiceLimits,
                ],
            ],
        ]);
    }

    public function competitions(Request $request, QuizGradeService $grades, QuizSubjectCatalogService $subjects)
    {
        $student = $request->user();
        $this->assertStudent($student);
        $quizGrade = $grades->normalizeStudent($student);
        abort_if(! $quizGrade, 422, 'Student class must map to Grade 1-10 before starting a quiz.');

        $availableWindow = function ($query) {
            $query->where(function ($inner) {
                $inner->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })->where(function ($inner) {
                $inner->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
        };

        $school = QuizMasterSet::where('mode', QuizRuleService::MODE_SCHOOL)
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('class_id')->orWhere('class_id', $quizGrade))
            ->where($availableWindow)
            ->latest('id')
            ->get()
            ->map(fn (QuizMasterSet $set) => $this->competitionPayload($set, $subjects));

        $global = QuizMasterSet::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->where('mode', QuizRuleService::MODE_GLOBAL)
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('class_id')->orWhere('class_id', $quizGrade))
            ->where($availableWindow)
            ->latest('id')
            ->get()
            ->map(fn (QuizMasterSet $set) => $this->competitionPayload($set, $subjects));

        return response()->json([
            'data' => [
                'grade' => $quizGrade,
                'school' => $school,
                'global' => $global,
            ],
        ]);
    }

    public function image(Request $request)
    {
        $this->assertStudent($request->user());

        $data = $request->validate([
            'src' => ['required', 'string', 'max:500'],
        ]);

        $path = parse_url($data['src'], PHP_URL_PATH) ?: $data['src'];
        $path = ltrim($path, '/');

        $allowedRoots = [
            'quiz-question-images/' => public_path('quiz-question-images'),
            'storage/quiz/questions/' => storage_path('app/public/quiz/questions'),
        ];

        $root = collect($allowedRoots)->first(fn ($basePath, $prefix) => str_starts_with($path, $prefix));
        abort_unless($root, 403);

        $base = realpath($root);
        $file = realpath(public_path($path));

        abort_unless($base && $file && ($file === $base || str_starts_with($file, $base . DIRECTORY_SEPARATOR)), 403);
        abort_unless(File::isFile($file), 404, 'Question image not found.');

        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg') {
            $image = new \Imagick();
            $image->setBackgroundColor(new \ImagickPixel('transparent'));
            $image->readImage($file);
            $image->setImageFormat('png');

            return response($image->getImagesBlob(), 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }

        return response()->file($file, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function activeAttempt(Request $request)
    {
        $student = $request->user();
        $this->assertStudent($student);

        $attempt = QuizAttempt::where('student_id', $student->id)
            ->where('is_completed', false)
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereIn('quiz_mode', [
                QuizRuleService::MODE_PRACTICE,
                QuizRuleService::MODE_SCHOOL,
                QuizRuleService::MODE_GLOBAL,
            ])
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $attempt ? $this->attemptPayload($attempt) : null,
        ]);
    }

    public function startPractice(
        Request $request,
        QuizRuleService $rules,
        StudentSkillService $skills,
        QuestionSelectionService $selector,
        QuizAttemptService $attempts,
        QuizGradeService $grades
    ) {
        $student = $request->user();
        $data = $request->validate([
            'subject_id' => ['nullable', 'integer'],
            'question_count' => ['required', 'integer', Rule::in([20, 30, 50])],
        ]);

        $this->assertStudent($student);
        $quizGrade = $grades->normalizeStudent($student);
        abort_if(! $quizGrade, 422, 'Student class must map to Grade 1-10 before starting a quiz.');
        $rules->assertModeAllowed(QuizRuleService::MODE_PRACTICE, $this->addonSettings());

        $template = $rules->template(QuizRuleService::MODE_PRACTICE, (int) $data['question_count']);
        $attempts->assertAttemptLimit($student, $template);

        $subjectId = filled($data['subject_id'] ?? null) ? (int) $data['subject_id'] : null;
        $profile = $skills->profile($student, $subjectId);
        $questionRules = $rules->rulesForStudent($template, (int) $profile->skill_rating);
        $questions = $selector->selectForRules($student, $quizGrade, $subjectId, $questionRules);
        $attempt = $attempts->create($student, $template, $questions, null, $subjectId, $quizGrade);

        return response()->json(['data' => $this->attemptPayload($attempt)]);
    }

    public function startCompetition(
        Request $request,
        QuizRuleService $rules,
        QuizAttemptService $attempts,
        QuizGradeService $grades
    ) {
        $student = $request->user();
        $data = $request->validate([
            'mode' => ['required', Rule::in([QuizRuleService::MODE_SCHOOL, QuizRuleService::MODE_GLOBAL])],
            'master_set_id' => ['required', 'integer'],
        ]);

        $this->assertStudent($student);
        $quizGrade = $grades->normalizeStudent($student);
        abort_if(! $quizGrade, 422, 'Student class must map to Grade 1-10 before starting a quiz.');
        $rules->assertModeAllowed($data['mode'], $this->addonSettings());

        $masterSetQuery = $data['mode'] === QuizRuleService::MODE_GLOBAL
            ? QuizMasterSet::withoutGlobalScope('tenant')->whereNull('tenant_id')
            : QuizMasterSet::query();

        $masterSet = $masterSetQuery
            ->with('questions')
            ->where('id', $data['master_set_id'])
            ->where('mode', $data['mode'])
            ->where('status', 'published')
            ->firstOrFail();

        abort_if($masterSet->starts_at && now()->lt($masterSet->starts_at), 403, 'This competition has not started yet.');
        abort_if($masterSet->ends_at && now()->gt($masterSet->ends_at), 403, 'This competition has ended.');
        abort_if($masterSet->class_id && (int) $masterSet->class_id !== $quizGrade, 403, 'This competition is not for your grade.');

        $template = $masterSet->template ?: $rules->template($data['mode']);
        $attempts->assertAttemptLimit($student, $template, $masterSet);
        $attempt = $attempts->create($student, $template, $masterSet->questions->shuffle()->values(), $masterSet, null, $quizGrade);

        return response()->json(['data' => $this->attemptPayload($attempt)]);
    }

    public function showAttempt(Request $request, string $subdomain, QuizAttempt $attempt, QuizAttemptService $attempts)
    {
        $attempts->assertOwnAttempt($attempt, $request->user());

        return response()->json(['data' => $this->attemptPayload($attempt->load('questions.question'))]);
    }

    public function saveAnswer(Request $request, string $subdomain, QuizAttempt $attempt, QuizAttemptService $attempts)
    {
        $attempts->assertOwnAttempt($attempt, $request->user());
        abort_if($attempt->is_completed, 422, 'This attempt is already completed.');
        abort_if($attempt->expires_at && now()->greaterThan($attempt->expires_at), 422, 'This attempt has expired.');

        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'answer' => ['required'],
            'time_taken' => ['nullable', 'integer', 'min:0'],
        ]);

        $attempt->loadMissing('questions.question', 'answers');
        $attemptQuestion = $attempt->questions->firstWhere('question_id', (int) $data['question_id']);
        abort_unless($attemptQuestion, 403, 'Question is not part of this attempt.');
        abort_if(
            $attempt->answers->contains('question_id', (int) $data['question_id']),
            422,
            'This answer is locked and cannot be changed.'
        );

        $previousQuestionIds = $attempt->questions
            ->where('position', '<', $attemptQuestion->position)
            ->pluck('question_id');

        if ($previousQuestionIds->isNotEmpty()) {
            $answeredPrevious = $attempt->answers
                ->whereIn('question_id', $previousQuestionIds->all())
                ->count();

            abort_if(
                $answeredPrevious < $previousQuestionIds->count(),
                422,
                'Answer the current question before moving forward.'
            );
        }

        $validOptions = collect($attemptQuestion->options_json ?? [])
            ->pluck('key')
            ->filter()
            ->map(fn ($key) => (string) $key)
            ->all();

        abort_if($validOptions && ! in_array((string) $data['answer'], $validOptions, true), 422, 'Selected answer is not valid for this question.');

        $inserted = DB::table('quiz_attempt_answers')->insertOrIgnore([
            'attempt_id' => $attempt->id,
            'question_id' => $data['question_id'],
            'selected_answer_json' => json_encode(['answer' => $data['answer'] ?? null]),
            'is_correct' => false,
            'points_awarded' => 0,
            'time_taken' => (int) ($data['time_taken'] ?? 0),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        abort_if(
            $inserted === 0,
            422,
            'This answer is locked and cannot be changed.'
        );

        return response()->json([
            'message' => 'Answer saved and locked.',
            'data' => $this->attemptPayload($attempt->fresh(['questions.question', 'answers'])),
        ]);
    }

    public function submit(Request $request, string $subdomain, QuizAttempt $attempt, QuizAttemptService $attempts, QuizScoringService $scoring)
    {
        $student = $request->user();
        $attempts->assertOwnAttempt($attempt, $student);

        $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.answer' => ['nullable'],
            'answers.*.time_taken' => ['nullable', 'integer', 'min:0'],
        ]);

        $attempt->loadMissing('questions', 'answers');
        abort_if(
            $attempt->answers->count() < $attempt->questions->count(),
            422,
            'All questions must be answered in order before submitting.'
        );

        $answers = $attempt->answers->map(fn (QuizAttemptAnswer $answer) => [
            'question_id' => (int) $answer->question_id,
            'answer' => $answer->selected_answer_json['answer'] ?? null,
            'time_taken' => (int) $answer->time_taken,
        ])->values()->all();

        $attempt = $scoring->submit($attempt, $student, $answers);

        return response()->json(['data' => $this->resultPayload($attempt)]);
    }

    public function event(Request $request, string $subdomain, QuizAttempt $attempt, QuizAttemptService $attempts, AntiCheatService $antiCheat)
    {
        $attempts->assertOwnAttempt($attempt, $request->user());

        $data = $request->validate([
            'event_type' => ['required', 'string', 'max:80'],
            'payload' => ['nullable', 'array'],
        ]);

        $antiCheat->record($attempt, $data['event_type'], $data['payload'] ?? []);

        return response()->json(['message' => 'Event recorded.']);
    }

    public function result(Request $request, string $subdomain, QuizAttempt $attempt, QuizAttemptService $attempts)
    {
        $attempts->assertOwnAttempt($attempt, $request->user());
        abort_unless($attempt->is_completed, 403, 'Result is available after submission.');

        return response()->json(['data' => $this->resultPayload($attempt->load('questions.question', 'answers'))]);
    }

    public function leaderboard(Request $request, string $subdomain, string $scope)
    {
        abort_unless(in_array($scope, ['school', 'global'], true), 404);

        $period = $request->query('period_key', now()->format('o-\WW'));
        $scopeId = $scope === 'global' ? 'all' : (string) tenant('id');

        $query = $scope === 'global'
            ? QuizLeaderboard::withoutGlobalScope('tenant')
            : QuizLeaderboard::query();

        $rows = $query->where('scope', $scope)
            ->where('scope_id', $scopeId)
            ->where('period_key', $period)
            ->orderBy('rank')
            ->limit(100)
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function questionBank(Request $request)
    {
        abort_unless(in_array((int) $request->user()->user_type, [1, 2], true), 403);

        $query = QuizQuestion::query()
            ->when($request->integer('class_id'), fn ($q, $v) => $q->where('class_id', $v))
            ->when($request->integer('subject_id'), fn ($q, $v) => $q->where('subject_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest();

        return response()->json(['data' => $query->paginate(25)]);
    }

    public function storeQuestion(Request $request)
    {
        abort_unless(in_array((int) $request->user()->user_type, [1, 2], true), 403);

        $data = $request->validate([
            'class_id' => ['required', 'integer', 'between:1,10'],
            'subject_id' => ['required', 'integer'],
            'chapter_id' => ['nullable', 'integer'],
            'topic_id' => ['nullable', 'integer'],
            'difficulty_score' => ['required', 'integer', 'between:1,10'],
            'question_type' => ['nullable', 'string', 'max:40'],
            'question_text' => ['required', 'string'],
            'question_html' => ['nullable', 'string'],
            'options_json' => ['required', 'array', 'min:2'],
            'correct_answer_json' => ['required', 'array'],
            'explanation' => ['nullable', 'string'],
            'hint' => ['nullable', 'string'],
            'estimated_time' => ['nullable', 'integer', 'min:5'],
            'points' => ['nullable', 'integer', 'min:1'],
            'language' => ['nullable', 'string', 'max:12'],
            'visibility' => ['nullable', Rule::in(['global', 'school_private'])],
            'status' => ['nullable', Rule::in(['draft', 'review', 'published', 'archived'])],
        ]);

        $question = QuizQuestion::create(array_merge($data, [
            'tenant_id' => tenant('id'),
            'created_by' => $request->user()->id,
            'status' => $data['status'] ?? 'draft',
            'visibility' => $data['visibility'] ?? 'global',
        ]));

        return response()->json(['data' => $question], 201);
    }

    private function assertStudent($user): void
    {
        abort_unless((int) $user->user_type === 3, 403, 'Only students can start quiz attempts.');
        abort_if(empty($user->class_id), 422, 'Student class is required before starting a quiz.');
    }

    private function addonSettings(): array
    {
        return TenantAddon::forTenant((string) tenant('id'))
            ->where('addon_slug', 'quiz_competition')
            ->active()
            ->first()?->settings ?? [];
    }

    private function attemptPayload(QuizAttempt $attempt): array
    {
        $attempt->loadMissing('questions.question', 'answers');
        $answeredIds = $attempt->answers->pluck('question_id')->map(fn ($id) => (int) $id)->all();
        $nextQuestion = $attempt->is_completed
            ? null
            : $attempt->questions->first(fn ($attemptQuestion) => ! in_array((int) $attemptQuestion->question_id, $answeredIds, true));

        return [
            'id' => $attempt->id,
            'uuid' => $attempt->uuid,
            'mode' => $attempt->quiz_mode,
            'expires_at' => $attempt->expires_at,
            'is_completed' => $attempt->is_completed,
            'locked_navigation' => true,
            'question_count' => (int) $attempt->question_count,
            'answered_count' => count($answeredIds),
            'remaining_count' => max(0, (int) $attempt->question_count - count($answeredIds)),
            'can_submit' => count($answeredIds) >= (int) $attempt->question_count,
            'current_question' => $nextQuestion ? $this->questionPayload($nextQuestion) : null,
            'questions' => $nextQuestion ? [$this->questionPayload($nextQuestion)] : [],
        ];
    }

    private function resultPayload(QuizAttempt $attempt): array
    {
        $answerMap = $attempt->answers->keyBy('question_id');

        return [
            'id' => $attempt->id,
            'score' => $attempt->score,
            'max_score' => $attempt->max_score,
            'accuracy' => $attempt->accuracy,
            'time_taken' => $attempt->time_taken,
            'is_flagged' => $attempt->is_flagged,
            'flags' => $attempt->flags_json ?? [],
            'questions' => $attempt->questions->map(function ($attemptQuestion) use ($answerMap) {
                $question = $attemptQuestion->question;
                $answer = $answerMap->get($question->id);

                return [
                    'id' => $question->id,
                    'question_text' => $question->question_text,
                    'question_image_src' => $this->absoluteUrl($question->question_image_src),
                    'question_image_alt' => $question->question_image_alt,
                    'selected_answer' => $answer?->selected_answer_json['answer'] ?? null,
                    'correct_answer' => $question->correct_answer_json,
                    'is_correct' => (bool) $answer?->is_correct,
                    'points_awarded' => $answer?->points_awarded ?? 0,
                    'explanation' => $question->explanation,
                ];
            })->values(),
        ];
    }

    private function questionPayload($attemptQuestion): array
    {
        $question = $attemptQuestion->question;

        return [
            'id' => $attemptQuestion->question_id,
            'position' => $attemptQuestion->position,
            'question_text' => $question?->question_text,
            'question_html' => $question?->question_html,
            'question_image_src' => $this->absoluteUrl($question?->question_image_src),
            'question_image_alt' => $question?->question_image_alt,
            'question_type' => $question?->question_type,
            'difficulty_score' => $question?->difficulty_score,
            'options' => $attemptQuestion->options_json,
            'estimated_time' => $question?->estimated_time,
        ];
    }

    private function absoluteUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return url($url);
    }

    private function competitionPayload(QuizMasterSet $set, QuizSubjectCatalogService $subjects): array
    {
        return [
            'id' => $set->id,
            'title' => $set->title,
            'mode' => $set->mode,
            'grade' => $set->class_id,
            'subject_id' => $set->subject_id,
            'subject_name' => $subjects->label((int) $set->subject_id),
            'starts_at' => $set->starts_at,
            'ends_at' => $set->ends_at,
            'status' => $set->status,
        ];
    }
}
