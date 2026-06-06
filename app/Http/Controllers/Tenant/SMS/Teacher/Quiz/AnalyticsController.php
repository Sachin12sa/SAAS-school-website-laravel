<?php

namespace App\Http\Controllers\Tenant\SMS\Teacher\Quiz;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $teacherId = (int) $request->user()->id;
        $assignedPairs = DB::table('class_subject_timetables')
            ->select('class_id', 'subject_id')
            ->where('tenant_id', (string) tenant('id'))
            ->where('teacher_id', $teacherId)
            ->where('is_break', false)
            ->distinct()
            ->get();

        $attempts = $this->scopedAttempts($teacherId);

        $summary = (clone $attempts)
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) as completed')
            ->selectRaw('AVG(CASE WHEN is_completed = 1 THEN accuracy ELSE NULL END) as avg_accuracy')
            ->selectRaw('AVG(CASE WHEN is_completed = 1 THEN score ELSE NULL END) as avg_score')
            ->first();

        $classPerformance = (clone $attempts)
            ->leftJoin('classes as c', 'c.id', '=', 'quiz_attempts.class_id')
            ->leftJoin('subjects as s', 's.id', '=', 'quiz_attempts.subject_id')
            ->select('quiz_attempts.class_id', 'quiz_attempts.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('AVG(quiz_attempts.accuracy) as avg_accuracy')
            ->selectRaw('AVG(quiz_attempts.score) as avg_score')
            ->where('quiz_attempts.is_completed', true)
            ->groupBy('quiz_attempts.class_id', 'quiz_attempts.subject_id', 'c.name', 's.name')
            ->orderBy('quiz_attempts.class_id')
            ->orderBy('quiz_attempts.subject_id')
            ->get();

        $weakTopics = DB::table('quiz_attempt_answers as qaa')
            ->join('quiz_attempts as qa', 'qa.id', '=', 'qaa.attempt_id')
            ->join('quiz_questions as qq', 'qq.id', '=', 'qaa.question_id')
            ->leftJoin('subjects as s', 's.id', '=', 'qq.subject_id')
            ->leftJoin('quiz_chapters as qc', 'qc.id', '=', 'qq.chapter_id')
            ->leftJoin('quiz_topics as qt', 'qt.id', '=', 'qq.topic_id')
            ->where('qa.tenant_id', (string) tenant('id'))
            ->where('qa.is_completed', true)
            ->whereExists(function ($query) use ($teacherId) {
                $query->selectRaw('1')
                    ->from('class_subject_timetables as cst')
                    ->whereColumn('cst.class_id', 'qa.class_id')
                    ->whereColumn('cst.subject_id', 'qa.subject_id')
                    ->where('cst.tenant_id', (string) tenant('id'))
                    ->where('cst.teacher_id', $teacherId)
                    ->where('cst.is_break', false);
            })
            ->select('qq.subject_id', 'qq.chapter_id', 'qq.topic_id')
            ->selectRaw('MAX(s.name) as subject_name')
            ->selectRaw('MAX(qc.name) as chapter_name')
            ->selectRaw('MAX(qt.name) as topic_name')
            ->selectRaw('COUNT(*) as answers')
            ->selectRaw('AVG(CASE WHEN qaa.is_correct = 1 THEN 1 ELSE 0 END) * 100 as accuracy')
            ->groupBy('qq.subject_id', 'qq.chapter_id', 'qq.topic_id')
            ->havingRaw('COUNT(*) >= 3')
            ->orderBy('accuracy')
            ->limit(20)
            ->get();

        return view('tenant.sms.teacher.quiz.analytics.index', compact(
            'assignedPairs',
            'summary',
            'classPerformance',
            'weakTopics'
        ));
    }

    private function scopedAttempts(int $teacherId)
    {
        return DB::table('quiz_attempts')
            ->where('quiz_attempts.tenant_id', (string) tenant('id'))
            ->whereExists(function ($query) use ($teacherId) {
                $query->selectRaw('1')
                    ->from('class_subject_timetables as cst')
                    ->whereColumn('cst.class_id', 'quiz_attempts.class_id')
                    ->whereColumn('cst.subject_id', 'quiz_attempts.subject_id')
                    ->where('cst.tenant_id', (string) tenant('id'))
                    ->where('cst.teacher_id', $teacherId)
                    ->where('cst.is_break', false);
            });
    }
}
