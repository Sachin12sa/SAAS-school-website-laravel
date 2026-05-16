<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HostelGatePass extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'student_id', 'hostel_id', 'out_at', 'expected_return_at', 'returned_at', 'purpose', 'status', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'out_at' => 'datetime',
            'expected_return_at' => 'datetime',
            'returned_at' => 'datetime',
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
}
