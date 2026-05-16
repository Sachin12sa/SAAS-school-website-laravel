<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class TimeSlot extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'name',
        'day_type',
        'start_time',
        'end_time',
        'is_break',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_break' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
