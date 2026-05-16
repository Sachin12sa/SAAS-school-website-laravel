<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffContract extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'staff_id',
        'employment_type',
        'payroll_mode',
        'contract_start_date',
        'contract_end_date',
        'base_salary',
        'target_minutes_per_week',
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
            'contract_end_date' => 'date',
            'base_salary' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'overtime_multiplier' => 'decimal:2',
        ];
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function payrollAdjustments()
    {
        return $this->hasMany(PayrollAdjustment::class);
    }

    public function getTargetHoursPerWeekAttribute(): float
    {
        return round(((int) $this->target_minutes_per_week) / 60, 2);
    }
}
