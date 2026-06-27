<?php

namespace App\Http\Controllers\Tenant\SMS\Student\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizAttemptAnswer;
use App\Models\Quiz\StudentQuizSubject;
use App\Services\Quiz\QuestionSelectionService;
use App\Services\Quiz\QuizAccessService;
use App\Services\Quiz\QuizAttemptService;
use App\Services\Quiz\QuizGradeService;
use App\Services\Quiz\QuizRuleService;
use App\Services\Quiz\QuizScoringService;
use App\Services\Quiz\QuizSubjectCatalogService;
use App\Services\Quiz\StudentSkillService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PracticeController extends Controller
{
    public function index(Request $request, StudentSkillService $skills, QuizGradeService $grades, QuizSubjectCatalogService $subjectsCatalog)
    {
        $student = $request->user();
        $quizGrade = $grades->normalizeStudent($student);
        // Show core + local + only the optional subjects this student personally takes.
        $subjects = $subjectsCatalog->optionsForStudent($student, (int) $quizGrade);
        $selectableOptionals = $subjectsCatalog->selectableOptionals((int) $quizGrade);
        $chosenOptionalIds = $subjectsCatalog->studentOptionalIds($student)->all();
        $profiles = collect();

        if ($subjects->isNotEmpty()) {
            $profiles = $subjects->mapWithKeys(fn ($subject) => [
                $subject->subject_id => $skills->profile($student, $subject->subject_id),
            ]);
        }

        $allSubjectProfile = $skills->profile($student, null);

        $attempts = QuizAttempt::where('student_id', $student->id)
            ->where('quiz_mode', QuizRuleService::MODE_PRACTICE)
            ->latest('id')
            ->limit(10)
            ->get();

        return view('tenant.sms.student.quiz.index', compact('subjects', 'profiles', 'allSubjectProfile', 'attempts', 'quizGrade', 'selectableOptionals', 'chosenOptionalIds'));
    }

    public function start(
        Request $request,
        QuizRuleService $rules,
        StudentSkillService $skills,
        QuestionSelectionService $selector,
        QuizAttemptService $attempts,
        QuizGradeService $grades,
        QuizAccessService $access,
        QuizSubjectCatalogService $subjectsCatalog
    ) {
        $student = $request->user();

        $data = $request->validate([
            'subject_id' => ['nullable', 'integer'],
            'question_count' => ['required', 'integer', Rule::in([20, 30, 50])],
            'difficulty' => ['nullable', Rule::in(array_keys(QuizRuleService::DIFFICULTY_LEVELS))],
        ]);

        $quizGrade = $grades->normalizeStudent($student);
        if (! $quizGrade || ! $access->studentEligible($student)) {
            return back()->withErrors([
                'grade' => 'Quiz practice is not available for your class. It is offered to Grade 1-10 students your school has enabled.',
            ]);
        }

        $template = $rules->template(QuizRuleService::MODE_PRACTICE, (int) $data['question_count']);
        $attempts->assertAttemptLimit($student, $template);

        $subjectId = filled($data['subject_id'] ?? null) ? (int) $data['subject_id'] : null;
        $difficulty = $data['difficulty'] ?? 'adaptive';
        $profile = $skills->profile($student, $subjectId);
        $questionRules = $rules->rulesForDifficulty($template, (int) $profile->skill_rating, $difficulty);
        // For "All subjects", only draw from the subjects this student actually studies.
        $allowedSubjectIds = $subjectId ? null : $subjectsCatalog->studentSubjectIds($student, $quizGrade)->all();
        $questions = $selector->selectForRules($student, $quizGrade, $subjectId, $questionRules, $allowedSubjectIds);
        $attempt = $attempts->create($student, $template, $questions, null, $subjectId, $quizGrade);

        return redirect()->route('sms.student.quiz.practice.show', $attempt);
    }

    public function saveSubjects(Request $request, QuizSubjectCatalogService $subjectsCatalog, QuizGradeService $grades)
    {
        $student = $request->user();
        $quizGrade = $grades->normalizeStudent($student);

        $data = $request->validate([
            'subjects' => ['array'],
            'subjects.*' => ['integer'],
        ]);

        // Only allow optionals the school actually offers for this grade.
        $allowed = $subjectsCatalog->selectableOptionals((int) $quizGrade)->pluck('id')->map(fn ($id) => (int) $id);
        $chosen = collect($data['subjects'] ?? [])->map(fn ($id) => (int) $id)->filter(fn ($id) => $allowed->contains($id))->unique();

        StudentQuizSubject::where('student_id', $student->id)->delete();
        foreach ($chosen as $subjectId) {
            StudentQuizSubject::create(['student_id' => $student->id, 'subject_id' => $subjectId]);
        }

        return back()->with('success', 'Your optional subjects were saved.');
    }

    public function show(Request $request, QuizAttempt $attempt, QuizAttemptService $attempts)
    {
        $attempts->assertOwnAttempt($attempt, $request->user());
        $attempt->load('questions.question', 'answers');

        if ($attempt->is_completed) {
            return redirect()->route('sms.student.quiz.practice.result', $attempt);
        }

        $answeredIds = $attempt->answers->pluck('question_id')->map(fn ($id) => (int) $id)->all();
        $attemptQuestion = $attempt->questions->first(fn ($question) => ! in_array((int) $question->question_id, $answeredIds, true));
        $answeredCount = count($answeredIds);
        $canSubmit = $answeredCount >= (int) $attempt->question_count;

        return view('tenant.sms.student.quiz.show', compact('attempt', 'attemptQuestion', 'answeredCount', 'canSubmit'));
    }

    public function answer(Request $request, QuizAttempt $attempt, QuizAttemptService $attempts)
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

        return redirect()->route('sms.student.quiz.practice.show', $attempt)
            ->with('success', 'Answer saved and locked.');
    }

    public function submit(Request $request, QuizAttempt $attempt, QuizAttemptService $attempts, QuizScoringService $scoring)
    {
        $student = $request->user();
        $attempts->assertOwnAttempt($attempt, $student);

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

        $scoring->submit($attempt, $student, $answers);

        return redirect()->route('sms.student.quiz.practice.result', $attempt);
    }

    public function result(Request $request, QuizAttempt $attempt, QuizAttemptService $attempts)
    {
        $attempts->assertOwnAttempt($attempt, $request->user());
        abort_unless($attempt->is_completed, 403);

        $attempt->load('questions.question', 'answers');

        return view('tenant.sms.student.quiz.result', compact('attempt'));
    }

}
