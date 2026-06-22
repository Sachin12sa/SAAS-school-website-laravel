<?php

namespace App\Models\Academic;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoursePlan extends Model
{
    use HasTenantScope, SoftDeletes;

    protected $table = 'course_plans';

    protected $fillable = [
        'tenant_id', 'academic_session_id', 'class_subject_id', 'class_id',
        'subject_id', 'program_id', 'program_level_id', 'batch_id',
        'teacher_id', 'level_track', 'title', 'academic_year_label',
        'description', 'course_outcomes', 'credit_hours',
        'total_planned_periods', 'total_weightage_marks',
        'status', 'is_template', 'reviewed_by', 'reviewed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at'     => 'datetime',
            'course_outcomes' => 'array',
            'credit_hours'    => 'decimal:2',
            'is_template'     => 'boolean',
        ];
    }

    // ── Status helpers ────────────────────────────────────────────────────

    public const STATUS_DRAFT            = 'draft';
    public const STATUS_PENDING_REVIEW   = 'pending_review';
    public const STATUS_APPROVED         = 'approved';
    public const STATUS_REVISION         = 'revision_required';

    public const TRACK_PRESCHOOL  = 'preschool';
    public const TRACK_PRIMARY    = 'primary';
    public const TRACK_ACADEMIC   = 'academic';
    public const TRACK_HIGHER_ED  = 'higher_ed';   // university — Program → Semester → Course

    /**
     * Derive the level track from the class name.
     * Nursery / KG / Pre → preschool | Grade 1-5 → primary | Grade 6+ → academic
     */
    public static function trackForClassName(string $className): string
    {
        $lower = strtolower($className);
        if (str_contains($lower, 'nursar') || str_contains($lower, 'nursary') ||
            str_contains($lower, 'kg') || str_contains($lower, 'kinder') ||
            str_contains($lower, 'pre') || str_contains($lower, 'playgroup')) {
            return self::TRACK_PRESCHOOL;
        }
        if (preg_match('/grade\s*[1-5]|class\s*[1-5]|\b[1-5]\b/i', $className)) {
            return self::TRACK_PRIMARY;
        }
        return self::TRACK_ACADEMIC;
    }

    public function isPreschool(): bool  { return $this->level_track === self::TRACK_PRESCHOOL; }
    public function isPrimary(): bool    { return $this->level_track === self::TRACK_PRIMARY; }
    public function isHigherEd(): bool   { return $this->level_track === self::TRACK_HIGHER_ED; }

    /** Where this plan applies — "Class 7" (K-12) or "BBA · Semester 1" (HE). */
    public function contextLabel(): string
    {
        if ($this->isHigherEd()) {
            $bits = array_filter([
                $this->program?->name,
                $this->programLevel?->label,
                $this->batch?->name,
            ]);
            return $bits ? implode(' · ', $bits) : 'Higher Education';
        }
        return $this->classModel?->name ?? '—';
    }
    public function isApproved(): bool   { return $this->status === self::STATUS_APPROVED; }
    public function isDraft(): bool      { return $this->status === self::STATUS_DRAFT; }

    /** Units may be added/edited only while the plan is a draft or under revision. */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REVISION], true);
    }

    /** A plan can be (re)submitted from draft or after a revision request. */
    public function isSubmittable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REVISION], true);
    }

    // ── Relations ─────────────────────────────────────────────────────────

    public function units(): HasMany
    {
        return $this->hasMany(CoursePlanUnit::class, 'course_plan_id')->orderBy('sort_order');
    }

    public function lessonPlans(): HasMany
    {
        return $this->hasMany(LessonPlan::class, 'course_plan_id');
    }

    public function feedbacks()
    {
        return $this->morphMany(LessonPlanFeedback::class, 'feedbackable');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'teacher_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'reviewed_by');
    }

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ClassModel::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Subject::class, 'subject_id');
    }

    // ── Higher-Ed anchors ─────────────────────────────────────────────────
    public function program(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HigherEd\Program::class, 'program_id');
    }

    public function programLevel(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HigherEd\ProgramLevel::class, 'program_level_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\HigherEd\Batch::class, 'batch_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(\App\Models\AcademicSessionModel::class, 'academic_session_id');
    }

    // ── Analytics helpers ─────────────────────────────────────────────────

    /** Percentage of planned periods actually executed (0–100). */
    public function executionPercentage(): float
    {
        if ($this->total_planned_periods <= 0) return 0;
        $executed = $this->units()->sum('actual_periods_executed');
        return round(($executed / $this->total_planned_periods) * 100, 1);
    }
}
