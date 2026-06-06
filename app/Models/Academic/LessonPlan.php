<?php

namespace App\Models\Academic;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LessonPlan extends Model
{
    use HasTenantScope, SoftDeletes;

    protected $table = 'lesson_plans';

    protected $fillable = [
        'tenant_id', 'course_plan_unit_id', 'course_plan_id', 'teacher_id',
        'class_id', 'subject_id',
        'planned_date', 'period_number', 'duration_minutes',
        'learning_objectives', 'instructional_materials',
        'hook_activity', 'hook_duration_minutes',
        'teaching_steps',
        'assessment_description', 'assessment_duration_minutes', 'assessment_type',
        'homework_id',
        'status', 'approved_by', 'approved_at',
        'proxy_teacher_id', 'substitute_assignment_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'planned_date'            => 'date',
            'learning_objectives'     => 'array',
            'instructional_materials' => 'array',
            'teaching_steps'          => 'array',
            'approved_at'             => 'datetime',
        ];
    }

    // ── Status constants ──────────────────────────────────────────────────
    public const STATUS_DRAFT          = 'draft';
    public const STATUS_PENDING        = 'pending_review';
    public const STATUS_APPROVED       = 'approved';
    public const STATUS_REVISION       = 'revision_required';
    public const STATUS_EXECUTED       = 'executed';

    // Bloom's taxonomy verb groups for objective hints
    public const BLOOMS_VERBS = [
        'remember'  => ['define','list','recall','identify','name','state'],
        'understand'=> ['explain','summarize','classify','describe','interpret'],
        'apply'     => ['solve','use','demonstrate','calculate','implement'],
        'analyze'   => ['compare','differentiate','examine','analyze','break down'],
        'evaluate'  => ['judge','justify','critique','assess','evaluate'],
        'create'    => ['design','construct','compose','plan','create'],
    ];

    public function isApproved(): bool  { return $this->status === self::STATUS_APPROVED; }
    public function isExecuted(): bool  { return $this->status === self::STATUS_EXECUTED; }
    public function isDraft(): bool     { return $this->status === self::STATUS_DRAFT; }

    /** Teacher who holds this plan can view it; proxy teacher can also read if assigned. */
    public function isAccessibleBy(int $userId): bool
    {
        return $this->teacher_id === $userId || $this->proxy_teacher_id === $userId;
    }

    // ── Relations ─────────────────────────────────────────────────────────

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CoursePlanUnit::class, 'course_plan_unit_id');
    }

    public function coursePlan(): BelongsTo
    {
        return $this->belongsTo(CoursePlan::class, 'course_plan_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'teacher_id');
    }

    public function proxyTeacher(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'proxy_teacher_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    public function homework(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HomeworkModel::class, 'homework_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LessonPlanLog::class, 'lesson_plan_id')->latest('logged_at');
    }

    /** Latest reflection log */
    public function latestLog()
    {
        return $this->hasOne(LessonPlanLog::class, 'lesson_plan_id')->latestOfMany('logged_at');
    }

    public function feedbacks()
    {
        return $this->morphMany(LessonPlanFeedback::class, 'feedbackable');
    }
}
