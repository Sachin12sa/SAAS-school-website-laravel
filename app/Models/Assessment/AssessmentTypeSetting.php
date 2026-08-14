<?php

namespace App\Models\Assessment;

use App\Enums\AssessmentType;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * One assessment type as a school has configured it.
 *
 * Named ...Setting to keep it clearly distinct from the AssessmentType enum,
 * which is the ENGINE. This row is the school's presentation of one: its own
 * label, whether it is offered, where it appears in the list.
 *
 * Behaviour is never read from here. Whether marks or ratings are captured,
 * whether other assessments are folded in, whether credits apply — all of that
 * comes from handler(), which returns the enum, so a school renaming a type can
 * never change what the engine does with it.
 */
class AssessmentTypeSetting extends Model
{
    use HasTenantScope;

    protected $table = 'assessment_types';

    protected $fillable = [
        'tenant_id', 'handler', 'label', 'description',
        'is_active', 'is_system', 'sort_order',
    ];

    protected $attributes = [
        'is_active'  => true,
        'is_system'  => false,
        'sort_order' => 0,
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'is_system'  => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * The engine this type runs on.
     *
     * Falls back to Custom rather than throwing: a row whose handler no longer
     * exists in code is a configuration problem, and taking down every screen
     * that lists types is a worse answer than showing it as a plain custom one.
     */
    public function handler(): AssessmentType
    {
        return AssessmentType::tryFrom((string) $this->handler) ?? AssessmentType::Custom;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('label');
    }

    /**
     * What a school should be offered when creating an assessment.
     *
     * Falls back to the built-in enum list when the school has no rows yet —
     * a fresh tenant created before this table existed, or one whose rows were
     * wiped. An empty type dropdown makes the module unusable, and defaulting
     * to the engine's own list is always correct.
     *
     * @return array<string,string> id => label
     */
    public static function options(): array
    {
        $rows = static::query()->active()->ordered()->get();

        if ($rows->isEmpty()) {
            return AssessmentType::options();
        }

        return $rows->mapWithKeys(fn (self $row) => [$row->id => $row->label])->all();
    }
}
