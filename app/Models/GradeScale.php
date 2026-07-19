<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * A named grade scale "set" — owns its grade bands (marks_grades).
 * An exam grades against one scale; null on the exam = the tenant default.
 */
class GradeScale extends Model
{
    use HasTenantScope;

    protected $table = 'grade_scales';

    /** GPA aggregation methodologies the builder offers. */
    public const METHODOLOGIES = [
        'simple' => [
            'label'   => 'Simple Average',
            'formula' => 'GPA = Σ Grade Points of all subjects ÷ Total No. of Subjects',
            'hint'    => 'Every subject counts equally — no credit weighting.',
        ],
        'credit_weighted' => [
            'label'   => 'NEB Credit Weighted',
            'formula' => 'GPA = Σ (GP × (Th Credit + Pr Credit)) ÷ Σ (Th Credit + Pr Credit)',
            'hint'    => 'NEB style — subjects with more theory + practical credit hours weigh more.',
        ],
        'cgpa' => [
            'label'   => 'CGPA (Total Credit)',
            'formula' => 'GPA = Σ (Total Credit × Final GP) ÷ Σ Total Credit',
            'hint'    => 'Weighted by each subject\'s total credit hour.',
        ],
    ];

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'methodology',
        'is_default',
        'created_by',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function bands(): HasMany
    {
        return $this->hasMany(MarksGradeModel::class, 'grade_scale_id');
    }

    /** The tenant's default scale (falls back to the first one). */
    public static function defaultScale(): ?self
    {
        return static::where('is_default', true)->first() ?? static::orderBy('id')->first();
    }

    /** Guarantee a default scale exists for this tenant, returning it. */
    public static function ensureDefault(): self
    {
        if ($scale = static::where('is_default', true)->first()) {
            return $scale;
        }
        if ($any = static::orderBy('id')->first()) {
            $any->update(['is_default' => true]);
            return $any;
        }
        return static::create([
            'name'       => 'Default Scale',
            'is_default' => true,
            'created_by' => Auth::id(),
        ]);
    }

    /** Make this the one and only default scale for the tenant. */
    public function makeDefault(): void
    {
        static::where('id', '!=', $this->id)->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }
}
