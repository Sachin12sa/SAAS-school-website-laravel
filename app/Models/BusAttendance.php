<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class BusAttendance extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'student_id',
        'bus_id',
        'bus_route_id',
        'attendance_date',
        'status',
        'attendance_type',
        'created_by',
    ];

    protected $casts = [
        'attendance_date' => 'date',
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

    public function markedBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
