<?php

namespace App\Services\Academic;

use App\Models\Academic\CoursePlan;
use App\Models\Academic\CoursePlanUnit;
use App\Models\Academic\LessonPlanFeedback;
use App\Models\AcademicSessionModel;
use App\Models\ClassSubjectModel;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class CoursePlanService
{
    /**
     * Create a new course plan for a class-subject.
     * Derives the level_track automatically from the class name.
     */
    public function create(array $data, int $teacherId): CoursePlan
    {
        $classSubject = ClassSubjectModel::findOrFail($data['class_subject_id']);
        $className = \App\Models\ClassModel::find($classSubject->class_id)?->name ?? '';
        $track = CoursePlan::trackForClassName($className);
        $session = AcademicSessionModel::getCurrent();
        $subject = Subject::find($classSubject->subject_id);

        return DB::transaction(function () use ($data, $teacherId, $classSubject, $track, $session, $subject) {
            return CoursePlan::create([
                'academic_session_id'   => $data['academic_session_id'] ?? $session?->id,
                'class_subject_id'      => $classSubject->id,
                'class_id'              => $classSubject->class_id,
                'subject_id'            => $classSubject->subject_id,
                'teacher_id'            => $teacherId,
                'level_track'           => $track,
                'title'                 => $data['title'] ?? ($subject?->name . ' — Course Plan'),
                'academic_year_label'   => $data['academic_year_label'] ?? $session?->name,
                'description'           => $data['description'] ?? null,
                'total_planned_periods' => $data['total_planned_periods'] ?? 0,
                'total_weightage_marks' => $data['total_weightage_marks'] ?? 100,
                'status'                => CoursePlan::STATUS_DRAFT,
                'created_by'            => $teacherId,
            ]);
        });
    }

    /**
     * Add or update a unit within a course plan.
     */
    public function saveUnit(CoursePlan $plan, array $data, ?int $unitId = null): CoursePlanUnit
    {
        $fillable = [
            'course_plan_id'              => $plan->id,
            'sort_order'                  => $data['sort_order'] ?? 1,
            'title'                       => $data['title'],
            'description'                 => $data['description'] ?? null,
            'estimated_teaching_periods'  => (int)($data['estimated_teaching_periods'] ?? 1),
            'exam_weightage_marks'        => (int)($data['exam_weightage_marks'] ?? 0),
            'target_term_id'              => $data['target_term_id'] ?? null,
            'target_completion_date'      => $data['target_completion_date'] ?? null,
            'learning_resources'          => $data['learning_resources'] ?? null,
            // Academic track
            'board_competency_code'       => $data['board_competency_code'] ?? null,
            'sub_topics'                  => $data['sub_topics'] ?? null,
            'textbook_reference'          => $data['textbook_reference'] ?? null,
            // Preschool / primary track
            'theme'                       => $data['theme'] ?? null,
            'sensory_activities'          => $data['sensory_activities'] ?? null,
            'behavioral_objectives'       => $data['behavioral_objectives'] ?? null,
            'storybook_reference'         => $data['storybook_reference'] ?? null,
            'created_by'                  => $data['created_by'] ?? null,
        ];

        if ($unitId) {
            $unit = CoursePlanUnit::findOrFail($unitId);
            $unit->update($fillable);
            return $unit;
        }

        return CoursePlanUnit::create($fillable);
    }

    /**
     * Coordinator submits review decision.
     * Returns the updated plan.
     */
    public function submitReview(CoursePlan $plan, int $reviewerId, string $decision, ?string $feedback = null): CoursePlan
    {
        abort_unless(in_array($decision, [CoursePlan::STATUS_APPROVED, CoursePlan::STATUS_REVISION]), 422, 'Invalid decision.');
        // Separation of duties: a teacher cannot approve their own plan.
        abort_if($plan->teacher_id === $reviewerId, 403, 'You cannot review your own plan — a different coordinator must approve it.');
        // Only a submitted plan can be reviewed.
        abort_unless($plan->status === CoursePlan::STATUS_PENDING_REVIEW, 422, 'Only plans pending review can be approved or returned.');

        DB::transaction(function () use ($plan, $reviewerId, $decision, $feedback) {
            $plan->update([
                'status'      => $decision,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            if ($feedback) {
                LessonPlanFeedback::create([
                    'feedbackable_type' => CoursePlan::class,
                    'feedbackable_id'   => $plan->id,
                    'from_user_id'      => $reviewerId,
                    'feedback_type'     => $decision === CoursePlan::STATUS_APPROVED ? 'approval' : 'revision',
                    'message'           => $feedback,
                ]);
            }
        });

        return $plan->fresh();
    }

    /**
     * Recalculate the plan's total_planned_periods from its units.
     */
    public function recalculateTotals(CoursePlan $plan): void
    {
        $plan->update([
            'total_planned_periods' => $plan->units()->sum('estimated_teaching_periods'),
            'total_weightage_marks' => $plan->units()->sum('exam_weightage_marks'),
        ]);
    }

    /**
     * Bulk reorder units by an array of [id => sort_order].
     */
    public function reorderUnits(CoursePlan $plan, array $orderMap): void
    {
        DB::transaction(function () use ($plan, $orderMap) {
            foreach ($orderMap as $unitId => $order) {
                CoursePlanUnit::where('id', $unitId)->where('course_plan_id', $plan->id)->update(['sort_order' => $order]);
            }
        });
    }
}
