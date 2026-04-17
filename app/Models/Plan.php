<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'stripe_price_id', 'khalti_product_id',
        'price', 'currency', 'interval', 'features', 'is_active',
        'discount', 'student_limit', 'parents_limit', 'staff_limit', 'teacher_limit',
        'period_type', 'period_value', 'is_recommended', 'is_free_trial', 'show_website',
    ];

    protected function casts(): array
    {
        return [
            'features'       => 'array',
            'is_active'      => 'boolean',
            'is_recommended' => 'boolean',
            'is_free_trial'  => 'boolean',
            'show_website'   => 'boolean',
        ];
    }

    public function tenants()
    {
        return $this->hasMany(Tenant::class, 'plan', 'slug');
    }

    /**
     * Human-readable period label e.g. "3 Months", "Lifetime"
     */
    public function periodLabel(): string
    {
        if ($this->period_type === 'lifetime') return 'Lifetime';
        return $this->period_value . ' ' . ucfirst($this->period_type);
    }

    /**
     * Calculate expiry date from now based on period_type & period_value.
     * Returns null for lifetime plans.
     */
    public function calculateExpiry(): ?\Carbon\Carbon
    {
        return match ($this->period_type) {
            'days'     => now()->addDays($this->period_value),
            'months'   => now()->addMonths($this->period_value),
            'years'    => now()->addYears($this->period_value),
            'lifetime' => null,
            default    => now()->addMonths(1),
        };
    }
}