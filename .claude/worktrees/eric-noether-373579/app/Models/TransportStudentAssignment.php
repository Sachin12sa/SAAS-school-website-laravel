<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class TransportStudentAssignment extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'stop_id', 'academic_session_id',
        'effective_from', 'effective_to', 'student_fee_id', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to'   => 'date',
        ];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function stop()
    {
        return $this->belongsTo(TransportStop::class, 'stop_id');
    }

    public function studentFee()
    {
        return $this->belongsTo(StudentFee::class, 'student_fee_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
