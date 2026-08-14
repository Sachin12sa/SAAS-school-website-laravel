<?php

namespace App\Models\Cas;

use App\Models\ClassModel;
use App\Models\Subject;
use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A curriculum unit (विषयक्षेत्र / एकाइ) for one class + subject.
 * Container for the learning-outcome indicators teachers rate through the year.
 */
class CurriculumUnit extends Model
{
    use HasTenantScope;

    protected $table = 'curriculum_units';

    protected $fillable = [
        'tenant_id', 'class_id', 'subject_id', 'title', 'content_domain',
        'source', 'sort_order',
        'weight', 'is_active', 'created_by',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function outcomes(): HasMany
    {
        return $this->hasMany(LearningOutcome::class, 'curriculum_unit_id')
            ->orderBy('sort_order')->orderBy('id');
    }

    public function activeOutcomes(): HasMany
    {
        return $this->outcomes()->where('is_active', true);
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(CasWorkLog::class, 'curriculum_unit_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Query helpers ────────────────────────────────────────────────────────

    /** Ordered active units for a class + subject. */
    public static function forClassSubject(int $classId, int $subjectId)
    {
        return self::where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get();
    }
}
