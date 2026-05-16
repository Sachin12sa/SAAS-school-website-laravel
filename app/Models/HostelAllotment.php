<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HostelAllotment extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'hostel_id', 'hostel_room_id', 'allotted_at', 'vacated_at', 'status', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'allotted_at' => 'date',
            'vacated_at' => 'date',
        ];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function hostel()
    {
        return $this->belongsTo(Hostel::class);
    }

    public function room()
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }
}
