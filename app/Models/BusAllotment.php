<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class BusAllotment extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'bus_id',
        'bus_route_id',
        'bus_stop_id',
        'allotment_type',
        'academic_session_id',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function bus()
    {
        return $this->belongsTo(Bus::class);
    }

    public function route()
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }

    public function stop()
    {
        return $this->belongsTo(BusStop::class, 'bus_stop_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    /**
     * Resolve the monthly fee for this allotment:
     *   stop.monthly_fee → route.monthly_fee → 0
     */
    public function getEffectiveFeeAttribute(): float
    {
        // Stop-level price takes priority
        if ($this->stop && $this->stop->monthly_fee !== null && $this->stop->monthly_fee > 0) {
            return (float) $this->stop->monthly_fee;
        }
        // Route-level fallback
        return (float) ($this->route?->monthly_fee ?? 0);
    }
}
