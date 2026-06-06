<?php

namespace App\Models\Academic;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable post-lesson reflection record.
 * Never updated after creation — append-only audit trail.
 */
class LessonPlanLog extends Model
{
    use HasTenantScope;

    protected $table = 'lesson_plan_logs';

    // NO softDeletes — immutable by design
    protected $fillable = [
        'tenant_id', 'lesson_plan_id', 'teacher_id',
        'execution_status', 'teacher_note',
        'actual_duration_minutes', 'students_present',
        'objectives_achieved', 'next_action', 'next_action_note',
        'logged_by', 'logged_at',
    ];

    protected function casts(): array
    {
        return [
            'logged_at'           => 'datetime',
            'objectives_achieved' => 'array',
        ];
    }

    /** Block updates to preserve immutability. */
    public function save(array $options = []): bool
    {
        if (! $this->exists) {
            return parent::save($options);
        }
        throw new \LogicException('LessonPlanLog records are immutable — create a new log instead.');
    }

    public const STATUS_COMPLETED           = 'completed';
    public const STATUS_PARTIALLY_COMPLETED = 'partially_completed';
    public const STATUS_DELAYED             = 'delayed';
    public const STATUS_CANCELLED           = 'cancelled';

    public function lessonPlan(): BelongsTo
    {
        return $this->belongsTo(LessonPlan::class, 'lesson_plan_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'logged_by');
    }
}
