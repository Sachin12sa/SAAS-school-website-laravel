<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffDuty extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'staff_id',
        'title',
        'duty_type',
        'duty_date',
        'start_time',
        'end_time',
        'minutes',
        'workload_weight',
        'payable_amount',
        'status',
        'source_type',
        'source_id',
        'assigned_by',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'duty_date' => 'date',
            'workload_weight' => 'decimal:2',
            'payable_amount' => 'decimal:2',
        ];
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function getWeightedMinutesAttribute(): int
    {
        return (int) round(((int) $this->minutes) * (float) $this->workload_weight);
    }
}
