<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventorySale extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'designation_id', 'sale_to_user_id', 'office_account_id',
        'bill_no', 'payment_status', 'sale_date', 'pay_via',
        'net_payable', 'paid_amount', 'due_amount', 'remarks', 'created_by',
    ];

    protected function casts(): array
    {
        return ['sale_date' => 'date'];
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function saleTo()
    {
        return $this->belongsTo(User::class, 'sale_to_user_id');
    }

    public function officeAccount()
    {
        return $this->belongsTo(OfficeAccount::class);
    }

    public function items()
    {
        return $this->hasMany(InventorySaleItem::class);
    }
}
