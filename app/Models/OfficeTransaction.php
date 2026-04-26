<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class OfficeTransaction extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'office_account_id', 'office_voucher_head_id', 'type', 'ref_no',
        'description', 'pay_via', 'amount', 'debit', 'credit', 'balance_after',
        'transaction_date', 'attachment', 'created_by',
    ];

    protected function casts(): array
    {
        return ['transaction_date' => 'date'];
    }

    public function account()
    {
        return $this->belongsTo(OfficeAccount::class, 'office_account_id');
    }

    public function voucherHead()
    {
        return $this->belongsTo(OfficeVoucherHead::class, 'office_voucher_head_id');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment ? Storage::disk('public')->url($this->attachment) : null;
    }
}
