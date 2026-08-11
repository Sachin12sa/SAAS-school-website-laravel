<?php

namespace App\Models\Assessment;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One student's overall computed result for an assessment.
 *
 * Null is meaningful here: a null `is_pass` means the school configured no pass
 * concept, a null `gpa` means GPA is switched off, and a null `rank` means
 * ranking is off or this student is not eligible for it. None of these are 0.
 */
class AssessmentResult extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_results';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'student_id', 'class_id', 'section_id',
        'total_obtained', 'total_full_marks', 'percentage',
        'grade', 'gpa', 'is_pass', 'rank', 'rank_scope', 'remark',
        'superseded_by_assessment_id', 'is_retake_result',
        'subjects_counted', 'subjects_failed', 'subjects_absent', 'subjects_incomplete',
        'calculated_at',
    ];

    protected $attributes = [
        'total_obtained'      => 0,
        'total_full_marks'    => 0,
        'subjects_counted'    => 0,
        'subjects_failed'     => 0,
        'subjects_absent'     => 0,
        'subjects_incomplete' => 0,
    ];

    protected $casts = [
        'total_obtained'   => 'decimal:2',
        'total_full_marks' => 'decimal:2',
        'percentage'       => 'decimal:2',
        'gpa'              => 'decimal:2',
        'is_pass'          => 'boolean',
        'is_retake_result' => 'boolean',
        'calculated_at'    => 'datetime',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function subjectResults(): HasMany
    {
        return $this->hasMany(AssessmentSubjectResult::class, 'assessment_id', 'assessment_id')
            ->where('student_id', $this->student_id);
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeForAssessment(Builder $q, int $assessmentId): Builder
    {
        return $q->where('assessment_id', $assessmentId);
    }

    /** Students who failed at least one subject — the failure list. */
    public function scopeFailed(Builder $q): Builder
    {
        return $q->where('is_pass', false);
    }

    public function scopeRanked(Builder $q): Builder
    {
        return $q->whereNotNull('rank')->orderBy('rank');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** The school configured no pass concept for this assessment. */
    public function hasNoPassConcept(): bool
    {
        return $this->is_pass === null;
    }

    public function isIncomplete(): bool
    {
        return $this->subjects_incomplete > 0;
    }
}
