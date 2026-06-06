<?php

namespace App\Models\Academic;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoursePlanUnit extends Model
{
    use HasTenantScope;

    protected $table = 'course_plan_units';

    protected $fillable = [
        'tenant_id', 'course_plan_id', 'sort_order', 'title', 'description',
        'estimated_teaching_periods', 'exam_weightage_marks',
        'target_term_id', 'target_completion_date', 'learning_resources',
        // Academic track
        'board_competency_code', 'sub_topics', 'textbook_reference',
        // Preschool / Primary track
        'theme', 'sensory_activities', 'behavioral_objectives', 'storybook_reference',
        // Tracking
        'actual_periods_executed', 'completion_status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'learning_resources'    => 'array',
            'sensory_activities'    => 'array',
            'behavioral_objectives' => 'array',
            'target_completion_date'=> 'date',
        ];
    }

    public const STATUS_NOT_STARTED    = 'not_started';
    public const STATUS_IN_PROGRESS    = 'in_progress';
    public const STATUS_COMPLETED      = 'completed';
    public const STATUS_BEHIND         = 'behind_schedule';

    public function isBehindSchedule(): bool
    {
        return $this->completion_status === self::STATUS_BEHIND;
    }

    public function remainingPeriods(): int
    {
        return max(0, $this->estimated_teaching_periods - $this->actual_periods_executed);
    }

    // ── Relations ─────────────────────────────────────────────────────────

    public function coursePlan(): BelongsTo
    {
        return $this->belongsTo(CoursePlan::class, 'course_plan_id');
    }

    public function lessonPlans(): HasMany
    {
        return $this->hasMany(LessonPlan::class, 'course_plan_unit_id')->orderBy('planned_date')->orderBy('period_number');
    }

    public function targetTerm(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ExamTerm::class, 'target_term_id');
    }
}
