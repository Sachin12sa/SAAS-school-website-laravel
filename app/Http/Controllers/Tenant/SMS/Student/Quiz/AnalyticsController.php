<?php

namespace App\Http\Controllers\Tenant\SMS\Student\Quiz;

use App\Http\Controllers\Controller;
use App\Services\Quiz\QuizSubjectCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $studentId = (int) $request->user()->id;

        $attempts = DB::table('quiz_attempts')
            ->where('quiz_attempts.tenant_id', (string) tenant('id'))
            ->where('quiz_attempts.student_id', $studentId);

        $summary = (clone $attempts)
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed')
            ->selectRaw('AVG(CASE WHEN is_completed = 1 THEN accuracy ELSE NULL END) as avg_accuracy')
            ->selectRaw('AVG(CASE WHEN is_completed = 1 THEN score ELSE NULL END) as avg_score')
            ->selectRaw("SUM(CASE WHEN quiz_mode = 'practice' AND DATE(quiz_attempts.created_at) = CURDATE() THEN 1 ELSE 0 END) as practice_today")
            ->first();

        $subjectCatalog = app(QuizSubjectCatalogService::class);

        $subjectPerformance = $subjectCatalog->decorateRows((clone $attempts)
            ->select('quiz_attempts.subject_id')
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('AVG(quiz_attempts.accuracy) as avg_accuracy')
            ->selectRaw('MAX(quiz_attempts.score) as best_score')
            ->where('quiz_attempts.is_completed', true)
            ->groupBy('quiz_attempts.subject_id')
            ->orderByDesc('avg_accuracy')
            ->get());

        $weakTopics = $subjectCatalog->decorateRows(DB::table('quiz_attempt_answers as qaa')
            ->join('quiz_attempts as qa', 'qa.id', '=', 'qaa.attempt_id')
            ->join('quiz_questions as qq', 'qq.id', '=', 'qaa.question_id')
            ->leftJoin('quiz_chapters as qc', 'qc.id', '=', 'qq.chapter_id')
            ->leftJoin('quiz_topics as qt', 'qt.id', '=', 'qq.topic_id')
            ->where('qa.tenant_id', (string) tenant('id'))
            ->where('qa.student_id', $studentId)
            ->where('qa.is_completed', true)
            ->select('qq.subject_id', 'qq.chapter_id', 'qq.topic_id')
            ->selectRaw('MAX(qc.name) as chapter_name')
            ->selectRaw('MAX(qt.name) as topic_name')
            ->selectRaw('COUNT(*) as answers')
            ->selectRaw('AVG(CASE WHEN qaa.is_correct = 1 THEN 1 ELSE 0 END) * 100 as accuracy')
            ->groupBy('qq.subject_id', 'qq.chapter_id', 'qq.topic_id')
            ->havingRaw('COUNT(*) >= 2')
            ->orderBy('accuracy')
            ->limit(12)
            ->get());

        $difficultyPerformance = DB::table('quiz_attempt_answers as qaa')
            ->join('quiz_attempts as qa', 'qa.id', '=', 'qaa.attempt_id')
            ->join('quiz_questions as qq', 'qq.id', '=', 'qaa.question_id')
            ->where('qa.tenant_id', (string) tenant('id'))
            ->where('qa.student_id', $studentId)
            ->where('qa.is_completed', true)
            ->select('qq.difficulty_score')
            ->selectRaw('COUNT(*) as answers')
            ->selectRaw('AVG(CASE WHEN qaa.is_correct = 1 THEN 1 ELSE 0 END) * 100 as accuracy')
            ->groupBy('qq.difficulty_score')
            ->orderBy('qq.difficulty_score')
            ->get();

        $recentAttempts = (clone $attempts)
            ->where('is_completed', true)
            ->latest('ended_at')
            ->limit(10)
            ->get();

        return view('tenant.sms.student.quiz.analytics.index', compact(
            'summary',
            'subjectPerformance',
            'weakTopics',
            'difficultyPerformance',
            'recentAttempts'
        ));
    }
}
