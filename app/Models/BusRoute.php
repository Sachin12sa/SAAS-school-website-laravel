<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class BusRoute extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'route_name',
        'start_point',
        'end_point',
        'monthly_fee',
        'status',
    ];

    protected $casts = [
        'monthly_fee' => 'decimal:2',
        'status' => 'integer',
    ];

    public function stops()
    {
        return $this->hasMany(BusStop::class)->orderBy('stop_order');
    }

    public function allotments()
    {
        return $this->hasMany(BusAllotment::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
