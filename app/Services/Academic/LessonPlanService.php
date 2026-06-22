<?php

namespace App\Services\Academic;

use App\Models\Academic\CoursePlanUnit;
use App\Models\Academic\LessonPlan;
use App\Models\Academic\LessonPlanFeedback;
use App\Models\Academic\LessonPlanLog;
use App\Models\HomeworkModel;
use Illuminate\Support\Facades\DB;

class LessonPlanService
{
    /**
     * Create a lesson plan under a unit.
     * Requires the parent course plan to be approved first.
     */
    public function create(CoursePlanUnit $unit, array $data, int $teacherId): LessonPlan
    {
        $plan = $unit->coursePlan;
        abort_if(! $plan->isApproved(), 422, 'Course plan must be approved before creating lesson plans.');

        return LessonPlan::create([
            'course_plan_unit_id'        => $unit->id,
            'course_plan_id'             => $plan->id,
            'teacher_id'                 => $teacherId,
            'class_id'                   => $plan->class_id,
            'subject_id'                 => $plan->subject_id,
            'planned_date'               => $data['planned_date'],
            'period_number'              => $data['period_number'] ?? 1,
            'duration_minutes'           => $data['duration_minutes'] ?? 45,
            'learning_objectives'        => $data['learning_objectives'] ?? null,
            'instructional_materials'    => $data['instructional_materials'] ?? null,
            'hook_activity'              => $data['hook_activity'] ?? null,
            'hook_duration_minutes'      => $data['hook_duration_minutes'] ?? 5,
            'teaching_steps'             => $data['teaching_steps'] ?? null,
            'assessment_description'     => $data['assessment_description'] ?? null,
            'assessment_duration_minutes'=> $data['assessment_duration_minutes'] ?? 10,
            'assessment_type'            => $data['assessment_type'] ?? 'classwork',
            'status'                     => LessonPlan::STATUS_DRAFT,
            'created_by'                 => $teacherId,
        ]);
    }

    /** Teacher submits a lesson plan for coordinator review. */
    public function submitForReview(LessonPlan $lessonPlan, int $teacherId): LessonPlan
    {
        abort_unless($lessonPlan->teacher_id === $teacherId, 403, 'Only the owner can submit for review.');
        abort_unless(in_array($lessonPlan->status, [LessonPlan::STATUS_DRAFT, LessonPlan::STATUS_REVISION], true), 422, 'Only draft or revision plans can be submitted.');
        $lessonPlan->update(['status' => LessonPlan::STATUS_PENDING]);
        app(AcademicPlanNotifier::class)->lessonPlanSubmitted($lessonPlan);
        return $lessonPlan;
    }

    /** Coordinator approves or requests revision. */
    public function reviewDecision(LessonPlan $lessonPlan, int $reviewerId, string $decision, ?string $feedback = null): LessonPlan
    {
        abort_unless(in_array($decision, [LessonPlan::STATUS_APPROVED, LessonPlan::STATUS_REVISION]), 422, 'Invalid decision.');
        // Separation of duties: a teacher cannot approve their own lesson plan.
        abort_if($lessonPlan->teacher_id === $reviewerId, 403, 'You cannot review your own lesson plan — a coordinator must approve it.');
        abort_unless($lessonPlan->status === LessonPlan::STATUS_PENDING, 422, 'Only lesson plans pending review can be approved or returned.');

        DB::transaction(function () use ($lessonPlan, $reviewerId, $decision, $feedback) {
            $lessonPlan->update([
                'status'      => $decision,
                'approved_by' => $reviewerId,
                'approved_at' => now(),
            ]);
            if ($feedback) {
                LessonPlanFeedback::create([
                    'feedbackable_type' => LessonPlan::class,
                    'feedbackable_id'   => $lessonPlan->id,
                    'from_user_id'      => $reviewerId,
                    'feedback_type'     => $decision === LessonPlan::STATUS_APPROVED ? 'approval' : 'revision',
                    'message'           => $feedback,
                ]);
            }
        });
        $fresh = $lessonPlan->fresh();
        app(AcademicPlanNotifier::class)->lessonPlanReviewed($fresh, $decision);
        return $fresh;
    }

    /**
     * Teacher logs a post-lesson reflection.
     * Marks the lesson as 'executed', increments unit actual periods,
     * and optionally creates a HomeworkModel pushed to students/parents.
     */
    public function logExecution(LessonPlan $lessonPlan, int $teacherId, array $logData): LessonPlanLog
    {
        abort_unless($lessonPlan->teacher_id === $teacherId, 403, 'Only the owner can log execution.');
        abort_unless($lessonPlan->isApproved(), 422, 'Cannot log execution for an unapproved lesson plan.');

        return DB::transaction(function () use ($lessonPlan, $teacherId, $logData) {
            // Use raw insert to preserve the immutability contract in the model
            $logId = DB::table('lesson_plan_logs')->insertGetId([
                'tenant_id'              => tenant('id'),
                'lesson_plan_id'         => $lessonPlan->id,
                'teacher_id'             => $teacherId,
                'execution_status'       => $logData['execution_status'],
                'teacher_note'           => $logData['teacher_note'] ?? null,
                'actual_duration_minutes'=> $logData['actual_duration_minutes'] ?? null,
                'students_present'       => $logData['students_present'] ?? null,
                'objectives_achieved'    => isset($logData['objectives_achieved'])
                    ? json_encode($logData['objectives_achieved']) : null,
                'next_action'            => $logData['next_action'] ?? 'continue',
                'next_action_note'       => $logData['next_action_note'] ?? null,
                'logged_by'              => $teacherId,
                'logged_at'              => now(),
                'created_at'             => now(),
                'updated_at'             => now(),
            ]);

            // Only a lesson that actually ran counts toward the unit's delivered
            // periods. A cancelled/delayed class is NOT executed — it stays approved
            // so the teacher can re-teach and log it later.
            $countsAsExecuted = in_array($logData['execution_status'], ['completed', 'partially_completed'], true);

            if ($countsAsExecuted) {
                $lessonPlan->update(['status' => LessonPlan::STATUS_EXECUTED]);

                $unit = $lessonPlan->unit;
                $newActual = $unit->actual_periods_executed + 1;
                $unit->update([
                    'actual_periods_executed' => $newActual,
                    'completion_status'       => $newActual >= $unit->estimated_teaching_periods
                        ? CoursePlanUnit::STATUS_COMPLETED
                        : CoursePlanUnit::STATUS_IN_PROGRESS,
                ]);
            }

            // Push homework to parent/student portal (class-based only — HE lessons
            // have no class to target, so skip the push there).
            if (! empty($logData['homework']) && $lessonPlan->class_id) {
                $hw = $this->pushHomework($lessonPlan, $logData['homework'], $teacherId);
                $lessonPlan->update(['homework_id' => $hw->id]);
            }

            return LessonPlanLog::find($logId);
        });
    }

    /** Create a HomeworkModel row from lesson execution. */
    private function pushHomework(LessonPlan $lessonPlan, array $hwData, int $teacherId): HomeworkModel
    {
        return HomeworkModel::create([
            'task_type'       => 'homework',
            'title'           => $hwData['title'],
            'class_id'        => $lessonPlan->class_id,
            'subject_id'      => $lessonPlan->subject_id,
            'homework_date'   => $lessonPlan->planned_date,
            'submission_date' => $hwData['submission_date'] ?? now()->addDay()->toDateString(),
            'description'     => $hwData['description'] ?? null,
            'max_marks'       => $hwData['max_marks'] ?? null,
            'created_by'      => $teacherId,
        ]);
    }

    /** Assign a proxy teacher read access for a lesson plan. */
    public function assignProxy(LessonPlan $lessonPlan, int $proxyTeacherId, ?int $substituteAssignmentId = null): void
    {
        $lessonPlan->update([
            'proxy_teacher_id'          => $proxyTeacherId,
            'substitute_assignment_id'  => $substituteAssignmentId,
        ]);
    }
}
