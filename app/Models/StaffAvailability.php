<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffAvailability extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'staff_id',
        'week_id',
        'is_available',
        'start_time',
        'end_time',
        'max_periods_per_day',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
        ];
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function week()
    {
        return $this->belongsTo(WeekModel::class, 'week_id');
    }
}
