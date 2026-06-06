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
        'monthly_fee',
        'distance_km',
    ];

    protected $casts = [
        'stop_order'  => 'integer',
        'monthly_fee' => 'decimal:2',
        'distance_km' => 'decimal:2',
    ];

    public function route()
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }

    /**
     * Effective monthly fee: stop price → route fallback → 0
     */
    public function getEffectiveFeeAttribute(): float
    {
        if ($this->monthly_fee !== null && $this->monthly_fee > 0) {
            return (float) $this->monthly_fee;
        }
        return (float) ($this->route?->monthly_fee ?? 0);
    }
}
