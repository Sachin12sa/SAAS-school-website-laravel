<?php

namespace App\Models\Assessment;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether GPA/CGPA is produced at all, and by which methodology.
 *
 * Independent of grading and of ranking: a school may award letter grades with
 * no GPA, or a GPA with no rank.
 */
class GpaRule extends Model
{
    use HasTenantScope;

    protected $table = 'gpa_rules';

    /** Mirrors GradeScale::METHODOLOGIES so GradingService stays the one implementation. */
    public const METHODOLOGIES = [
        'simple'          => 'Simple average of grade points',
        'credit_weighted' => 'Credit weighted (NEB style)',
        'cgpa'            => 'CGPA (total credit)',
    ];

    protected $fillable = [
        'tenant_id', 'name', 'is_enabled', 'methodology',
        'decimals', 'include_optional_subjects', 'is_default', 'created_by',
    ];

    protected $attributes = [
        'is_enabled'                => true,
        'methodology'               => 'simple',
        'decimals'                  => 2,
        'include_optional_subjects' => true,
        'is_default'                => false,
    ];

    protected $casts = [
        'is_enabled'                => 'boolean',
        'include_optional_subjects' => 'boolean',
        'is_default'                => 'boolean',
        'decimals'                  => 'integer',
    ];

    public function methodologyLabel(): string
    {
        return self::METHODOLOGIES[$this->methodology] ?? ucfirst((string) $this->methodology);
    }
}
