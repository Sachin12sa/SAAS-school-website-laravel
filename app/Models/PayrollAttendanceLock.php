<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class PayrollAttendanceLock extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'locked_month', 'locked_by', 'locked_at', 'notes', 'status',
    ];

    protected function casts(): array
    {
        return ['locked_at' => 'datetime'];
    }

    public function lockedByUser()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function scopeLocked($query)
    {
        return $query->where('status', 'locked');
    }
}
