<?php

namespace App\Models\Finance;

use App\Traits\HasTenantScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscountRegistry extends Model
{
    use HasTenantScope;

    protected $table = 'discount_registry';

    protected $fillable = [
        'tenant_id', 'name', 'discount_category', 'value_type', 'value',
        'scope', 'applicable_fee_type_ids', 'combination_rule', 'priority',
        'max_cap_amount', 'valid_from', 'valid_until', 'is_active',
        'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'max_cap_amount' => 'decimal:2',
            'applicable_fee_type_ids' => 'array',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_active' => 'boolean',
            'priority' => 'integer',
        ];
    }

    public function studentDiscounts(): HasMany
    {
        return $this->hasMany(StudentDiscount::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        $today = Carbon::today();

        return $query->where('is_active', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', $today);
            });
    }

    public function scopeOfCategory(Builder $query, string $category): Builder
    {
        return $query->where('discount_category', $category);
    }

    /**
     * Check if this discount applies to a specific fee type.
     */
    public function appliesToFeeType(int $feeTypeId): bool
    {
        if ($this->scope === 'global') {
            return true;
        }

        return is_array($this->applicable_fee_type_ids)
            && in_array($feeTypeId, $this->applicable_fee_type_ids);
    }

    /**
     * Calculate the discount amount for a given base amount and fee type.
     */
    public function calculateDiscount(float $baseAmount, int $feeTypeId): float
    {
        if (!$this->appliesToFeeType($feeTypeId)) {
            return 0;
        }

        $discount = $this->value_type === 'percent'
            ? $baseAmount * ($this->value / 100)
            : (float) $this->value;

        if ($this->max_cap_amount && $discount > $this->max_cap_amount) {
            $discount = (float) $this->max_cap_amount;
        }

        return min(round($discount, 2), $baseAmount);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->discount_category) {
            'scholarship' => 'Scholarship',
            'waiver' => 'Fee Waiver',
            'sibling' => 'Sibling Discount',
            'staff_child' => 'Staff Child',
            'other' => 'Other',
            default => ucfirst($this->discount_category),
        };
    }
}
