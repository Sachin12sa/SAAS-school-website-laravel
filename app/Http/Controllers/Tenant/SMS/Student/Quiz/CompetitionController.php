<?php

namespace App\Http\Controllers\Tenant\SMS\Student\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizMasterSet;
use App\Services\Quiz\QuizAttemptService;
use App\Services\Quiz\QuizGradeService;
use App\Services\Quiz\QuizRuleService;
use Illuminate\Http\Request;

class CompetitionController extends Controller
{
    public function index(Request $request, QuizGradeService $grades)
    {
        $student = $request->user();
        $quizGrade = $grades->normalizeStudent($student);

        $schoolCompetitions = QuizMasterSet::where('mode', QuizRuleService::MODE_SCHOOL)
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->where(function ($query) use ($quizGrade) {
                $query->whereNull('class_id')->orWhere('class_id', $quizGrade);
            })
            ->latest('id')
            ->get();

        $globalCompetitions = QuizMasterSet::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->where('mode', QuizRuleService::MODE_GLOBAL)
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->where(function ($query) use ($quizGrade) {
                $query->whereNull('class_id')->orWhere('class_id', $quizGrade);
            })
            ->latest('id')
            ->get();

        return view('tenant.sms.student.quiz.competitions.index', compact('schoolCompetitions', 'globalCompetitions'));
    }

    public function start(Request $request, int $competition, QuizAttemptService $attempts, QuizGradeService $grades)
    {
        $student = $request->user();
        $quizGrade = $grades->normalizeStudent($student);
        abort_if(! $quizGrade, 422, 'Your school class must map to Grade 1-10 before starting a competition.');

        $competition = QuizMasterSet::withoutGlobalScope('tenant')
            ->with('questions', 'template')
            ->where('id', $competition)
            ->where('status', 'published')
            ->firstOrFail();

        abort_if($competition->class_id && (int) $competition->class_id !== $quizGrade, 403);
        abort_if($competition->tenant_id && (string) $competition->tenant_id !== (string) tenant('id'), 403);
        abort_if($competition->starts_at && now()->lt($competition->starts_at), 403);
        abort_if($competition->ends_at && now()->gt($competition->ends_at), 403);

        $template = $competition->template;
        $attempts->assertAttemptLimit($student, $template, $competition);
        $attempt = $attempts->create($student, $template, $competition->questions->shuffle()->values(), $competition, null, $quizGrade);

        return redirect()->route('sms.student.quiz.practice.show', $attempt);
    }
}
