<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class FinanceApprovalRequest extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'request_type', 'source_type', 'source_id', 'title',
        'amount', 'status', 'requested_by', 'reviewed_by', 'reviewed_at',
        'office_account_id', 'notes', 'rejection_reason', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'reviewed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function officeAccount()
    {
        return $this->belongsTo(OfficeAccount::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
