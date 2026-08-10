<?php

namespace App\Models\Assessment;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One clause of a pass rule, e.g. "theory >= 27 marks" or "total >= 35%".
 */
class PassCondition extends Model
{
    use HasTenantScope;

    protected $table = 'pass_conditions';

    public const TARGETS = [
        'total'     => 'Total',
        'theory'    => 'Theory',
        'practical' => 'Practical',
        'internal'  => 'Internal / CAS',
        'component' => 'A specific component type',
        'subject'   => 'Every subject',
    ];

    protected $fillable = [
        'tenant_id', 'pass_rule_id', 'target', 'component_type',
        'comparator', 'value_type', 'value', 'sort_order',
    ];

    protected $attributes = [
        'target'     => 'total',
        'comparator' => 'gte',
        'value_type' => 'marks',
        'value'      => 0,
        'sort_order' => 0,
    ];

    protected $casts = [
        'value'      => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function passRule(): BelongsTo
    {
        return $this->belongsTo(PassRule::class, 'pass_rule_id');
    }

    /**
     * The context key this condition reads, e.g. `theory` or `theory_percent`.
     * For a component target the key is the component type itself.
     */
    public function contextKey(): string
    {
        $base = $this->target === 'component'
            ? (string) ($this->component_type ?: 'total')
            : $this->target;

        return $this->value_type === 'percent' ? $base.'_percent' : $base;
    }

    /**
     * @param  array<string,float|null>  $context
     */
    public function isSatisfiedBy(array $context): bool
    {
        $actual = $context[$this->contextKey()] ?? null;

        // A value the assessment does not produce (e.g. a practical condition on
        // a theory-only subject) cannot fail the student — it simply does not apply.
        if ($actual === null) {
            return true;
        }

        $threshold = (float) $this->value;

        return $this->comparator === 'gt'
            ? (float) $actual > $threshold
            : (float) $actual >= $threshold;
    }

    public function describe(): string
    {
        $target = self::TARGETS[$this->target] ?? $this->target;
        if ($this->target === 'component' && $this->component_type) {
            $target = ucfirst((string) $this->component_type);
        }

        return sprintf(
            '%s %s %s%s',
            $target,
            $this->comparator === 'gt' ? '>' : '>=',
            rtrim(rtrim((string) $this->value, '0'), '.'),
            $this->value_type === 'percent' ? '%' : ' marks'
        );
    }
}
