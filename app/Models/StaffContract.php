<?php

namespace App\Models;

use App\Models\HigherEd\Program;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffContract extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'staff_id',
        'employment_type',
        'is_he_faculty',
        'program_id',
        'payroll_mode',
        'payment_basis',
        'per_lecture_rate',
        'credit_hour_rate',
        'contract_start_date',
        'contract_end_date',
        'base_salary',
        'target_minutes_per_week',
        'min_minutes_per_week',
        'max_minutes_per_week',
        'hourly_rate',
        'working_days_count',
        'overtime_multiplier',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'contract_start_date' => 'date',
            'contract_end_date'   => 'date',
            'base_salary'         => 'decimal:2',
            'hourly_rate'         => 'decimal:2',
            'per_lecture_rate'    => 'decimal:2',
            'credit_hour_rate'    => 'decimal:2',
            'overtime_multiplier' => 'decimal:2',
            'is_he_faculty'       => 'boolean',
        ];
    }

    // ── Relationships ──────────────────────────────────────────────

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function payrollAdjustments()
    {
        return $this->hasMany(PayrollAdjustment::class);
    }

    // ── Computed Attributes ────────────────────────────────────────

    public function getTargetHoursPerWeekAttribute(): float
    {
        return round(((int) $this->target_minutes_per_week) / 60, 2);
    }

    public function getMinHoursPerWeekAttribute(): ?float
    {
        return $this->min_minutes_per_week ? round($this->min_minutes_per_week / 60, 2) : null;
    }

    public function getMaxHoursPerWeekAttribute(): ?float
    {
        return $this->max_minutes_per_week ? round($this->max_minutes_per_week / 60, 2) : null;
    }

    // ── Helpers ───────────────────────────────────────────────────

    /**
     * Calculate pay for a given number of conducted lectures / minutes taught.
     * Returns array: ['amount' => float, 'basis' => string, 'breakdown' => string]
     */
    public function calculateTeachingPay(int $lectureCount, int $minutesTaught, float $creditHoursTaught = 0): array
    {
        return match ($this->payment_basis) {
            'per_lecture' => [
                'amount'    => $lectureCount * (float) $this->per_lecture_rate,
                'basis'     => 'per_lecture',
                'breakdown' => "{$lectureCount} lectures × Rs " . number_format($this->per_lecture_rate, 0),
            ],
            'hourly' => [
                'amount'    => round($minutesTaught / 60, 2) * (float) $this->hourly_rate,
                'basis'     => 'hourly',
                'breakdown' => round($minutesTaught / 60, 2) . " hrs × Rs " . number_format($this->hourly_rate, 0),
            ],
            'credit_hour' => [
                'amount'    => $creditHoursTaught * (float) $this->credit_hour_rate,
                'basis'     => 'credit_hour',
                'breakdown' => "{$creditHoursTaught} credit hrs × Rs " . number_format($this->credit_hour_rate, 0),
            ],
            default => [
                'amount'    => 0,
                'basis'     => 'fixed',
                'breakdown' => 'Fixed salary — no lecture-based adjustment',
            ],
        };
    }

    public function paymentBasisLabel(): string
    {
        return match ($this->payment_basis) {
            'per_lecture'  => 'Per Lecture',
            'hourly'       => 'Hourly',
            'credit_hour'  => 'Per Credit Hour',
            default        => 'Fixed Salary',
        };
    }
}
