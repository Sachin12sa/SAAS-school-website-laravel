<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class PayrollAdjustment extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'employee_id', 'payroll_period', 'type', 'title',
        'amount', 'source', 'reference_id', 'status',
        'created_by', 'approved_by', 'approved_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeForPeriod($query, string $period)
    {
        return $query->where('payroll_period', $period);
    }
}
