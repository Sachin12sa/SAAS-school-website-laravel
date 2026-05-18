<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventoryPurchase extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'inventory_purchase_request_id', 'inventory_supplier_id', 'inventory_store_id', 'office_account_id',
        'bill_no', 'purchase_status', 'payment_status', 'purchase_date', 'pay_via',
        'net_payable', 'paid_amount', 'due_amount', 'remarks', 'created_by',
    ];

    protected function casts(): array
    {
        return ['purchase_date' => 'date'];
    }

    public function supplier()
    {
        return $this->belongsTo(InventorySupplier::class, 'inventory_supplier_id');
    }

    public function store()
    {
        return $this->belongsTo(InventoryStore::class, 'inventory_store_id');
    }

    public function officeAccount()
    {
        return $this->belongsTo(OfficeAccount::class);
    }

    public function items()
    {
        return $this->hasMany(InventoryPurchaseItem::class);
    }

    public function financeApproval()
    {
        return $this->morphOne(FinanceApprovalRequest::class, 'source');
    }

    public function request()
    {
        return $this->belongsTo(InventoryPurchaseRequest::class, 'inventory_purchase_request_id');
    }
}
