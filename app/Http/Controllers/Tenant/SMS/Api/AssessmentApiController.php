<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\ExamSession;
use App\Services\Assessment\FamilyResultService;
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

    public function __construct(private FamilyResultService $family) {}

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

        // The published-only rule lives in FamilyResultService, shared with both
        // web portals, so this endpoint cannot drift from what a guardian sees
        // in a browser. V1 history is filtered out here: the shipped app's
        // /exams* endpoints already serve it in their own shape, and returning
        // it twice would double every result in the app's list.
        $payload = $this->family->results($studentId)
            ->where('source', 'v2')
            ->map(fn (array $row) => [
                'assessment_id'   => $row['assessment_id'],
                'assessment_name' => $row['name'],
                'total_obtained'  => $row['total_obtained'],
                'total_full_marks'=> $row['total_full_marks'],
                'percentage'      => $row['percentage'],
                'grade'           => $row['grade'],
                // null stays null: "no GPA configured" and "no pass concept"
                // must survive the JSON boundary — the app renders them absent.
                'gpa'             => $row['gpa'],
                'is_pass'         => $row['is_pass'],
                'rank'            => $row['rank'],
                'is_retake'       => $row['is_retake'],
                'superseded'      => $row['superseded'],
                'subjects'        => collect($row['subjects'])->map(fn (array $s) => [
                    'name'       => $s['subject_name'],
                    'obtained'   => $s['obtained'],
                    'full_marks' => $s['full_marks'],
                    'percentage' => $s['percentage'],
                    'grade'      => $s['grade'],
                    'is_pass'    => $s['is_pass'],
                    'status'     => $s['status'],
                ])->values(),
            ])->values();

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

        // Scope matching lives in the service, shared with the web portals —
        // getting it wrong shows a child another section's routine. The
        // upcoming-only filter and the flat shape stay here, because they are
        // this endpoint's published contract with the shipped app.
        $sessions = $this->family->sessionsFor($student)
            ->filter(fn (ExamSession $session) => $session->session_date?->toDateString() >= now()->toDateString())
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
