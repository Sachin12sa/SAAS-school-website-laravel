<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class SchoolOperatingDay extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'week_id',
        'is_active',
        'start_time',
        'end_time',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function week()
    {
        return $this->belongsTo(WeekModel::class, 'week_id');
    }
}
