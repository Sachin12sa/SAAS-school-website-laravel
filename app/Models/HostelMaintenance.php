<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class HostelMaintenance extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'hostel_id', 'hostel_room_id', 'type', 'priority', 'requested_date',
        'description', 'estimated_cost', 'cost', 'approval_status', 'status', 'requested_by',
        'approved_by', 'approved_at', 'vendor_name', 'invoice_number', 'payment_method',
        'completion_note', 'completed_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'approved_at' => 'datetime',
            'completed_at' => 'date',
            'estimated_cost' => 'float',
            'cost' => 'float',
        ];
    }

    public function hostel() { return $this->belongsTo(Hostel::class); }
    public function room() { return $this->belongsTo(HostelRoom::class, 'hostel_room_id'); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
    public function financeApproval() { return $this->morphOne(FinanceApprovalRequest::class, 'source'); }
}
