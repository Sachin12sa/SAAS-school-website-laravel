<?php

namespace App\Models\Assessment;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scored part of a subject: Theory, Practical, Internal, Viva, Project…
 *
 * Components are optional. A subject with no practical work simply has no
 * practical row, and the entry screen therefore renders no practical column —
 * the spec's "contextual fields" rule, enforced by data rather than by UI flags.
 */
class AssessmentComponent extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_components';

    /** Known component types; `custom` covers anything a school invents. */
    public const TYPES = [
        'theory'     => 'Theory',
        'practical'  => 'Practical',
        'internal'   => 'Internal / CAS',
        'project'    => 'Project',
        'oral'       => 'Oral / Viva',
        'assignment' => 'Assignment',
        'custom'     => 'Custom',
    ];

    protected $fillable = [
        'tenant_id', 'assessment_subject_id', 'name', 'component_type',
        'full_marks', 'pass_marks', 'sort_order',
    ];

    /** In-memory defaults — see the note on Assessment::$attributes. */
    protected $attributes = [
        'component_type' => 'theory',
        'full_marks'     => 0,
        'sort_order'     => 0,
    ];

    protected $casts = [
        'full_marks' => 'decimal:2',
        'pass_marks' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function assessmentSubject(): BelongsTo
    {
        return $this->belongsTo(AssessmentSubject::class, 'assessment_subject_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->component_type] ?? ucfirst((string) $this->component_type);
    }

    /** Component-level pass conditions only apply where a threshold is set. */
    public function hasPassRule(): bool
    {
        return $this->pass_marks !== null;
    }
}
