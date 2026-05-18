<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamResource;
use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\MarksRegisterModel;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/exams
     * List of exams for the current session.
     */
    public function index(Request $request): JsonResponse
    {
        $exams = ExamModel::where('is_delete', 0)
            ->orderByDesc('id')
            ->get();

        return $this->success(['exams' => ExamResource::collection($exams)]);
    }

    /**
     * GET /api/v1/exams/results
     * - Student: their own marks
     * - Parent: marks for their children (requires ?student_id=)
     * - Teacher/Admin: requires ?student_id= and ?exam_id=
     *
     * Query params: ?exam_id= (required), ?student_id= (required for parent/admin)
     */
    public function results(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate(['exam_id' => ['required', 'integer']]);
        $examId = (int) $request->input('exam_id');

        $studentId = match ((int) $user->user_type) {
            3       => $user->id,
            4       => (int) $request->input('student_id', 0),
            default => (int) $request->input('student_id', 0),
        };

        if (! $studentId) {
            return $this->error('student_id is required.', 422);
        }

        // Get all marks for this student + exam
        $marks = MarksRegisterModel::select(
                'marks_registers.*',
                'exam_schedules.subject_id',
                'subjects.name as subject_name',
                'exam_schedules.full_mark',
                'exam_schedules.pass_mark',
            )
            ->join('exam_schedules', 'exam_schedules.id', '=', 'marks_registers.exam_schedule_id')
            ->join('subjects', 'subjects.id', '=', 'exam_schedules.subject_id')
            ->where('marks_registers.student_id', $studentId)
            ->where('marks_registers.exam_id', $examId)
            ->get();

        $results = $marks->map(function ($mark) {
            $total = ($mark->class_work ?? 0) + ($mark->home_work ?? 0) +
                     ($mark->test_work ?? 0) + ($mark->exam ?? 0);
            $passed = $mark->pass_mark ? $total >= $mark->pass_mark : null;

            return [
                'subject'    => $mark->subject_name,
                'class_work' => (float) ($mark->class_work ?? 0),
                'home_work'  => (float) ($mark->home_work ?? 0),
                'test_work'  => (float) ($mark->test_work ?? 0),
                'exam_marks' => (float) ($mark->exam ?? 0),
                'total'      => (float) $total,
                'full_mark'  => (float) ($mark->full_mark ?? 0),
                'pass_mark'  => (float) ($mark->pass_mark ?? 0),
                'percentage' => $mark->full_mark > 0 ? round(($total / $mark->full_mark) * 100, 1) : 0,
                'passed'     => $passed,
            ];
        });

        $exam = ExamModel::find($examId);

        return $this->success([
            'exam'       => ['id' => $examId, 'name' => $exam?->name],
            'student_id' => $studentId,
            'results'    => $results,
            'summary'    => [
                'total_obtained' => $results->sum('total'),
                'total_full'     => $results->sum('full_mark'),
                'percentage'     => $results->sum('full_mark') > 0
                    ? round(($results->sum('total') / $results->sum('full_mark')) * 100, 1) : 0,
                'subjects_passed'  => $results->where('passed', true)->count(),
                'subjects_failed'  => $results->where('passed', false)->count(),
            ],
        ]);
    }
}
