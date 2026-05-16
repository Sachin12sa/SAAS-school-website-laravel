<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Bus extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'bus_number',
        'model',
        'capacity',
        'driver_name',
        'driver_phone',
        'conductor_name',
        'conductor_phone',
        'insurance_expiry',
        'status',
    ];

    protected $casts = [
        'insurance_expiry' => 'date',
        'capacity' => 'integer',
        'status' => 'integer',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function allotments()
    {
        return $this->hasMany(BusAllotment::class);
    }

    public function attendances()
    {
        return $this->hasMany(BusAttendance::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
