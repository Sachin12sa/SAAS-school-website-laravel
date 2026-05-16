<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HostelAttendance extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'hostel_id', 'attendance_date', 'status', 'remarks', 'marked_by',
    ];

    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function hostel()
    {
        return $this->belongsTo(Hostel::class);
    }
}
