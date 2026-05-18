<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class BusMaintenance extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'bus_id',
        'type',
        'date',
        'cost',
        'estimated_cost',
        'description',
        'next_due_date',
        'mileage',
        'done_by',
        'status',
        'created_by',
        // Approval workflow
        'approval_status',
        'requested_by',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'invoice_number',
        'payment_method',
    ];

    protected $casts = [
        'date'          => 'date',
        'next_due_date' => 'date',
        'approved_at'   => 'datetime',
        'cost'          => 'float',
        'estimated_cost' => 'float',
    ];

    // ── Relationships ──────────────────────────────────────────────

    public function bus()
    {
        return $this->belongsTo(Bus::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function financeApproval()
    {
        return $this->morphOne(FinanceApprovalRequest::class, 'source');
    }

    // ── Scopes ────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('approval_status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    // ── Helpers ───────────────────────────────────────────────────

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->approval_status === 'rejected';
    }

    public function approvalStatusColor(): string
    {
        return match ($this->approval_status) {
            'approved' => 'success',
            'rejected' => 'danger',
            default    => 'warning',
        };
    }
}
