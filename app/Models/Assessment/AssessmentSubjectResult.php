<?php

namespace App\Models\Assessment;

use App\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's computed result for one subject.
 *
 * Written only by CalculationService — never edited directly. To change a
 * result you change the entries and recalculate, so the numbers always trace
 * back to what a teacher actually typed.
 */
class AssessmentSubjectResult extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_subject_results';

    protected $fillable = [
        'tenant_id', 'assessment_id', 'assessment_subject_id', 'student_id',
        'obtained', 'full_marks', 'percentage',
        'grade', 'grade_point', 'credit_hours', 'is_pass', 'status',
    ];

    protected $attributes = [
        'full_marks' => 0,
        'status'     => 'entered',
    ];

    protected $casts = [
        'obtained'    => 'decimal:2',
        'full_marks'  => 'decimal:2',
        'percentage'  => 'decimal:2',
        'grade_point' => 'decimal:2',
        'credit_hours' => 'decimal:2',
        'is_pass'     => 'boolean',
    ];

    public function assessmentSubject(): BelongsTo
    {
        return $this->belongsTo(AssessmentSubject::class, 'assessment_subject_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** A pass rule was configured and this subject failed it. */
    public function failed(): bool
    {
        return $this->is_pass === false;
    }
}
