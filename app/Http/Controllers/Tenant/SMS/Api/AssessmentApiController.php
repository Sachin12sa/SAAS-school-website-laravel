<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Assessment\ExamSession;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * V2 assessment results and schedule for the mobile app (replacement map row 16).
 *
 * Additive endpoints — the V1 /exams* endpoints keep their exact shape so the
 * shipped Flutter app is untouched until retirement.
 *
 * THE invariant of this controller: **only published results exist here.**
 * Draft, calculated, verified, approved and withheld assessments are invisible
 * to families through this surface, no matter what is stored. This is where
 * the governance lifecycle pays off for real users — nothing reaches a phone
 * before the principal presses Publish.
 */
class AssessmentApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/assessments/results
     * Student (the family login): own published results.
     * Teacher/Admin: pass ?student_id=.
     */
    public function results(Request $request): JsonResponse
    {
        $user = $request->user();

        $requested = (int) $request->input('student_id', 0);

        if ((int) $user->user_type === 3) {
            // A student asking for somebody else gets a refusal, not a silent
            // substitution of their own data — the API should say no, plainly.
            if ($requested !== 0 && $requested !== (int) $user->id) {
                return $this->error('Not authorised.', 403);
            }
            $studentId = (int) $user->id;
        } else {
            $studentId = $requested;
        }

        if ($studentId <= 0) {
            return $this->error('student_id is required.', 422);
        }

        $published = Assessment::published()->active()->pluck('name', 'id');

        $results = AssessmentResult::whereIn('assessment_id', $published->keys())
            ->where('student_id', $studentId)
            ->orderByDesc('assessment_id')
            ->get();

        $subjectRows = AssessmentSubjectResult::whereIn('assessment_id', $published->keys())
            ->where('student_id', $studentId)
            ->with('assessmentSubject.subject:id,name')
            ->get()
            ->groupBy('assessment_id');

        $payload = $results->map(fn (AssessmentResult $r) => [
            'assessment_id'   => (int) $r->assessment_id,
            'assessment_name' => $published[$r->assessment_id] ?? 'Assessment',
            'total_obtained'  => $r->total_obtained,
            'total_full_marks'=> $r->total_full_marks,
            'percentage'      => $r->percentage,
            'grade'           => $r->grade,
            // null stays null: "no GPA configured" and "no pass concept" must
            // survive the JSON boundary — the app renders them as absent.
            'gpa'             => $r->gpa,
            'is_pass'         => $r->is_pass,
            'rank'            => $r->rank,
            'subjects'        => ($subjectRows[$r->assessment_id] ?? collect())->map(fn ($s) => [
                'name'       => $s->assessmentSubject->subject->name
                    ?? ('Subject #'.($s->assessmentSubject->subject_id ?? '?')),
                'obtained'   => $s->obtained,
                'full_marks' => $s->full_marks,
                'percentage' => $s->percentage,
                'grade'      => $s->grade,
                'is_pass'    => $s->is_pass,
                'status'     => $s->status,
            ])->values(),
        ]);

        return $this->success(['results' => $payload]);
    }

    /**
     * GET /api/v1/assessments/schedule
     * Upcoming exam sessions for the student's own class/section.
     */
    public function schedule(Request $request): JsonResponse
    {
        $user = $request->user();

        $studentId = (int) $user->user_type === 3
            ? (int) $user->id
            : (int) $request->input('student_id', 0);

        $student = $studentId === (int) $user->id
            ? $user
            : \App\Models\User::find($studentId);

        if (! $student || $student->class_id === null) {
            return $this->success(['sessions' => []]);
        }

        $sessions = ExamSession::with([
                'assessment.scopes', 'assessmentSubject.subject:id,name', 'hall',
            ])
            ->whereDate('session_date', '>=', now()->toDateString())
            ->orderBy('session_date')->orderBy('starts_at')
            ->get()
            // The session applies when its assessment's scope covers this
            // student's class (whole class) or their exact section.
            ->filter(function (ExamSession $session) use ($student) {
                return $session->assessment?->scopes->contains(function ($scope) use ($student) {
                    return (int) $scope->class_id === (int) $student->class_id
                        && ($scope->section_id === null
                            || (int) $scope->section_id === (int) $student->section_id);
                }) ?? false;
            })
            ->values()
            ->map(fn (ExamSession $session) => [
                'assessment' => $session->assessment->name ?? '',
                'subject'    => $session->assessmentSubject->subject->name
                    ?? ('Subject #'.($session->assessmentSubject->subject_id ?? '?')),
                'date'       => $session->session_date->toDateString(),
                'starts_at'  => substr((string) $session->starts_at, 0, 5),
                'ends_at'    => substr((string) $session->ends_at, 0, 5),
                'hall'       => $session->hall->hall_no ?? null,
            ]);

        return $this->success(['sessions' => $sessions]);
    }
}
