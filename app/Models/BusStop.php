<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class BusStop extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'bus_route_id',
        'stop_name',
        'stop_order',
        'pickup_time',
        'drop_time',
    ];

    protected $casts = [
        'stop_order' => 'integer',
    ];

    public function route()
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }
}
