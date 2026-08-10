<?php

namespace App\Models\Assessment;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Whether there is a passing threshold at all — and if so, what it is.
 *
 * Pass/Fail being optional is a hard requirement (V2 §11): many schools only
 * record marks or grades and must never be forced to declare a pass line.
 * A disabled rule means "no pass concept", not "everyone fails".
 *
 * Conditions form a one-level tree combined with ALL or ANY, which covers the
 * real cases (theory AND practical AND total; or total OR aggregate) without
 * the complexity of arbitrary nesting.
 */
class PassRule extends Model
{
    use HasTenantScope;

    protected $table = 'pass_rules';

    public const LOGIC_ALL = 'all';
    public const LOGIC_ANY = 'any';

    /** NG (not graded) is a status value — a rule decides what it means. */
    public const NG_IGNORE     = 'ignore';
    public const NG_FAIL       = 'fail';
    public const NG_INCOMPLETE = 'incomplete';

    protected $fillable = [
        'tenant_id', 'name', 'description', 'is_enabled',
        'logic', 'ng_treatment', 'is_default', 'created_by',
    ];

    protected $attributes = [
        'is_enabled'   => true,
        'logic'        => self::LOGIC_ALL,
        'ng_treatment' => self::NG_IGNORE,
        'is_default'   => false,
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function conditions(): HasMany
    {
        return $this->hasMany(PassCondition::class, 'pass_rule_id')
            ->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Evaluate this rule against a flat context of already-computed values.
     *
     * The caller supplies both raw and percentage forms, e.g.
     *   ['total' => 72, 'total_percent' => 72.0,
     *    'theory' => 55, 'theory_percent' => 73.3, ...]
     *
     * Keeping the rule dumb (no marks arithmetic here) is deliberate: totals and
     * percentages are the calculation layer's job, so there is exactly one place
     * that knows how a percentage is derived.
     *
     * @param  array<string,float|null>  $context
     */
    public function passes(array $context): bool
    {
        // No pass concept configured — nothing can "fail".
        if (! $this->is_enabled) {
            return true;
        }

        $conditions = $this->relationLoaded('conditions')
            ? $this->conditions
            : $this->conditions()->get();

        // An enabled rule with no conditions is a misconfiguration, not a
        // licence to fail everyone. Treat it as pass and let validation surface it.
        if ($conditions->isEmpty()) {
            return true;
        }

        $results = $conditions->map(fn (PassCondition $c) => $c->isSatisfiedBy($context));

        return $this->logic === self::LOGIC_ANY
            ? $results->contains(true)
            : ! $results->contains(false);
    }
}
