<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Quiz\QuizSubjectCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'class_id' => ['nullable', 'integer', 'between:1,10'],
            'subject_id' => ['nullable', 'integer', 'min:1'],
            'student_id' => ['nullable', 'integer', 'min:1'],
            'quiz_mode' => ['nullable', 'in:practice,school_competition,global_championship'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $attempts = $this->attemptQuery($request);
        $summary = (clone $attempts)
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed')
            ->selectRaw('SUM(CASE WHEN is_flagged = 1 THEN 1 ELSE 0 END) as flagged')
            ->selectRaw('AVG(CASE WHEN is_completed = 1 THEN accuracy ELSE NULL END) as avg_accuracy')
            ->selectRaw('AVG(CASE WHEN is_completed = 1 THEN score ELSE NULL END) as avg_score')
            ->first();

        $subjectCatalog = app(QuizSubjectCatalogService::class);

        $classPerformance = $subjectCatalog->decorateRows((clone $attempts)
            ->select('quiz_attempts.class_id', 'quiz_attempts.subject_id')
            ->selectRaw('CONCAT("Grade ", quiz_attempts.class_id) as class_name')
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('AVG(quiz_attempts.accuracy) as avg_accuracy')
            ->selectRaw('AVG(quiz_attempts.score) as avg_score')
            ->selectRaw('SUM(CASE WHEN quiz_attempts.is_flagged = 1 THEN 1 ELSE 0 END) as flagged')
            ->where('quiz_attempts.is_completed', true)
            ->groupBy('quiz_attempts.class_id', 'quiz_attempts.subject_id')
            ->orderBy('quiz_attempts.class_id')
            ->orderBy('quiz_attempts.subject_id')
            ->limit(30)
            ->get());

        $weakTopics = $subjectCatalog->decorateRows($this->answerQuery($request)
            ->leftJoin('quiz_chapters as qc', 'qc.id', '=', 'qq.chapter_id')
            ->leftJoin('quiz_topics as qt', 'qt.id', '=', 'qq.topic_id')
            ->select('qq.class_id', 'qq.subject_id', 'qq.chapter_id', 'qq.topic_id')
            ->selectRaw('MAX(CONCAT("Grade ", qq.class_id)) as class_name')
            ->selectRaw('MAX(qc.name) as chapter_name')
            ->selectRaw('MAX(qt.name) as topic_name')
            ->selectRaw('COUNT(*) as answers')
            ->selectRaw('AVG(CASE WHEN qaa.is_correct = 1 THEN 1 ELSE 0 END) * 100 as accuracy')
            ->groupBy('qq.class_id', 'qq.subject_id', 'qq.chapter_id', 'qq.topic_id')
            ->havingRaw('COUNT(*) >= 3')
            ->orderBy('accuracy')
            ->limit(20)
            ->get());

        $difficultyPerformance = $this->answerQuery($request)
            ->select('qq.difficulty_score')
            ->selectRaw('COUNT(*) as answers')
            ->selectRaw('AVG(CASE WHEN qaa.is_correct = 1 THEN 1 ELSE 0 END) * 100 as accuracy')
            ->groupBy('qq.difficulty_score')
            ->orderBy('qq.difficulty_score')
            ->get();

        $studentPerformance = (clone $attempts)
            ->leftJoin('users as u', 'u.id', '=', 'quiz_attempts.student_id')
            ->select('quiz_attempts.student_id', 'u.name', 'u.last_name')
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('AVG(quiz_attempts.accuracy) as avg_accuracy')
            ->selectRaw('MAX(quiz_attempts.score) as best_score')
            ->where('quiz_attempts.is_completed', true)
            ->groupBy('quiz_attempts.student_id', 'u.name', 'u.last_name')
            ->orderByDesc('avg_accuracy')
            ->limit(20)
            ->get();

        return view('tenant.sms.admin.quiz.analytics.index', compact(
            'summary',
            'classPerformance',
            'weakTopics',
            'difficultyPerformance',
            'studentPerformance'
        ));
    }

    private function attemptQuery(Request $request)
    {
        return DB::table('quiz_attempts')
            ->where('quiz_attempts.tenant_id', (string) tenant('id'))
            ->when($request->filled('class_id'), fn ($q) => $q->where('quiz_attempts.class_id', $request->integer('class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('quiz_attempts.subject_id', $request->integer('subject_id')))
            ->when($request->filled('student_id'), fn ($q) => $q->where('quiz_attempts.student_id', $request->integer('student_id')))
            ->when($request->filled('quiz_mode'), fn ($q) => $q->where('quiz_attempts.quiz_mode', (string) $request->string('quiz_mode')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('quiz_attempts.created_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('quiz_attempts.created_at', '<=', $request->date('date_to')));
    }

    private function answerQuery(Request $request)
    {
        return DB::table('quiz_attempt_answers as qaa')
            ->join('quiz_attempts as qa', 'qa.id', '=', 'qaa.attempt_id')
            ->join('quiz_questions as qq', 'qq.id', '=', 'qaa.question_id')
            ->where('qa.tenant_id', (string) tenant('id'))
            ->where('qa.is_completed', true)
            ->when($request->filled('class_id'), fn ($q) => $q->where('qa.class_id', $request->integer('class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('qa.subject_id', $request->integer('subject_id')))
            ->when($request->filled('student_id'), fn ($q) => $q->where('qa.student_id', $request->integer('student_id')))
            ->when($request->filled('quiz_mode'), fn ($q) => $q->where('qa.quiz_mode', $request->string('quiz_mode')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('qa.created_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('qa.created_at', '<=', $request->date('date_to')));
    }
}
