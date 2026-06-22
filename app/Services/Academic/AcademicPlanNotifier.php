<?php

namespace App\Services\Academic;

use App\Models\Academic\CoursePlan;
use App\Models\Academic\LessonPlan;
use App\Models\User;
use App\Services\Notifications\SchoolNotificationService;

/**
 * Bell/push notifications for the course & lesson plan approval pipeline.
 * All sends are non-fatal — a notification failure never blocks the workflow.
 */
class AcademicPlanNotifier
{
    public function __construct(private SchoolNotificationService $notifier) {}

    /** Coordinators/admins for this tenant (the review audience). */
    private function coordinators()
    {
        return User::where('user_type', 1)->where('is_delete', 0)->get();
    }

    private function safeAlert(...$args): void
    {
        try {
            $this->notifier->alert(...$args);
        } catch (\Throwable) {
            // notifications are best-effort
        }
    }

    public function coursePlanSubmitted(CoursePlan $plan): void
    {
        $this->safeAlert(
            $this->coordinators(),
            'academic_planning',
            '📋 Course plan awaiting review',
            ($plan->teacher?->name ?? 'A teacher') . ' submitted “' . $plan->title . '” for review.',
            route('admin.academic.course-plans.show', $plan->id),
            'bi-journal-check',
            'info',
        );
    }

    public function coursePlanReviewed(CoursePlan $plan, string $decision): void
    {
        $teacher = User::find($plan->teacher_id);
        if (! $teacher) {
            return;
        }
        $approved = $decision === CoursePlan::STATUS_APPROVED;
        $this->safeAlert(
            $teacher,
            'academic_planning',
            $approved ? '✅ Course plan approved' : '✏️ Course plan needs revision',
            '“' . $plan->title . '” was ' . ($approved ? 'approved.' : 'returned for revision.'),
            route('admin.academic.course-plans.show', $plan->id),
            $approved ? 'bi-check-circle-fill' : 'bi-arrow-counterclockwise',
            $approved ? 'success' : 'warning',
        );
    }

    public function lessonPlanSubmitted(LessonPlan $lessonPlan): void
    {
        $this->safeAlert(
            $this->coordinators(),
            'academic_planning',
            '📝 Lesson plan awaiting review',
            ($lessonPlan->teacher?->name ?? 'A teacher') . ' submitted a lesson plan for '
                . optional($lessonPlan->planned_date)->format('d M Y') . '.',
            route('admin.academic.lesson-plans.show', $lessonPlan->id),
            'bi-journal-text',
            'info',
        );
    }

    public function lessonPlanReviewed(LessonPlan $lessonPlan, string $decision): void
    {
        $teacher = User::find($lessonPlan->teacher_id);
        if (! $teacher) {
            return;
        }
        $approved = $decision === LessonPlan::STATUS_APPROVED;
        $this->safeAlert(
            $teacher,
            'academic_planning',
            $approved ? '✅ Lesson plan approved' : '✏️ Lesson plan needs revision',
            'Your lesson plan for ' . optional($lessonPlan->planned_date)->format('d M Y')
                . ' was ' . ($approved ? 'approved.' : 'returned for revision.'),
            route('admin.academic.lesson-plans.show', $lessonPlan->id),
            $approved ? 'bi-check-circle-fill' : 'bi-arrow-counterclockwise',
            $approved ? 'success' : 'warning',
        );
    }
}
