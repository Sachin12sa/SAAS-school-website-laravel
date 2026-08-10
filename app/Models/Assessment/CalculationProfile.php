<?php

namespace App\Models\Assessment;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * How raw inputs are combined into a subject/overall value.
 *
 * Deliberately separate from the grading system: "how do I combine marks" and
 * "how does a value become a grade" are different questions, and V1 conflated
 * them by hanging `methodology` off the grade scale.
 */
class CalculationProfile extends Model
{
    use HasTenantScope;

    protected $table = 'calculation_profiles';

    public const METHODS = [
        'simple'          => 'Simple (marks → percentage → grade)',
        'weighted'        => 'Weighted components (e.g. Theory 70% + Practical 30%)',
        'credit_weighted' => 'Credit weighted (grade point × credit)',
        'gpa'             => 'GPA from subject grade points',
        'cgpa'            => 'CGPA across periods',
        'aggregate'       => 'Aggregate of several assessments',
        'combined'        => 'Combined (base + current + internal)',
        'framework'       => 'Framework-specific (e.g. a board method)',
        'evaluation'      => 'Evaluation (levels/indicators)',
        'custom'          => 'Custom',
    ];

    public const ROUNDING = ['none', 'half_up', 'half_down', 'ceil', 'floor'];

    protected $fillable = [
        'tenant_id', 'name', 'description', 'method',
        'rounding', 'decimals', 'config', 'is_default', 'created_by',
    ];

    protected $attributes = [
        'method'     => 'simple',
        'rounding'   => 'half_up',
        'decimals'   => 2,
        'is_default' => false,
    ];

    protected $casts = [
        'config'     => 'array',
        'decimals'   => 'integer',
        'is_default' => 'boolean',
    ];

    /** Apply this profile's rounding policy to a computed value. */
    public function round(float $value): float
    {
        return match ($this->rounding) {
            'none'      => $value,
            'half_down' => -round(-$value, $this->decimals),
            'ceil'      => ceil($value * 10 ** $this->decimals) / 10 ** $this->decimals,
            'floor'     => floor($value * 10 ** $this->decimals) / 10 ** $this->decimals,
            default     => round($value, $this->decimals),   // half_up
        };
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst((string) $this->method);
    }
}
