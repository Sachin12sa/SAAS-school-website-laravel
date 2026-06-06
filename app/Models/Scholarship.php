<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Scholarship extends Model
{
    use HasTenantScope;

    protected $table    = 'scholarships';
    protected $fillable = [
        'tenant_id', 'student_id', 'name', 'discount_type', 'discount_value',
        'applicable_fee_types', 'valid_from', 'valid_until', 'status',
        'approved_by', 'notes', 'created_by',
    ];
    protected $casts = [
        'applicable_fee_types' => 'array',
        'discount_value'       => 'float',
        'valid_from'           => 'date',
        'valid_until'          => 'date',
    ];

    public function student() { return $this->belongsTo(User::class, 'student_id'); }

    /** Is this scholarship currently active? */
    public function isActive(): bool
    {
        if ($this->status !== 'active') return false;
        $today = today();
        if ($this->valid_from && $this->valid_from->gt($today)) return false;
        if ($this->valid_until && $this->valid_until->lt($today)) return false;
        return true;
    }

    /**
     * Calculate the discount amount for a given fee type and base amount.
     */
    public function calculateDiscount(int $feeTypeId, float $baseAmount): float
    {
        // Check if this scholarship applies to this fee type
        if (! empty($this->applicable_fee_types) && ! in_array($feeTypeId, $this->applicable_fee_types)) {
            return 0.0;
        }

        return $this->discount_type === 'percent'
            ? round($baseAmount * ($this->discount_value / 100), 2)
            : min($this->discount_value, $baseAmount);
    }

    /**
     * Get all active scholarships for a student.
     */
    public static function getActiveForStudent(int $studentId): \Illuminate\Support\Collection
    {
        return static::where('student_id', $studentId)
            ->where('status', 'active')
            ->where('valid_from', '<=', today())
            ->where(function ($q) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', today());
            })
            ->get();
    }
}
