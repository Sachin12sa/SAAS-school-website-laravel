<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventoryPurchaseRequest extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'inventory_supplier_id', 'inventory_store_id', 'needed_by',
        'urgency', 'reason', 'estimated_amount', 'approved_amount', 'status',
        'requested_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'needed_by' => 'date',
            'approved_at' => 'datetime',
            'estimated_amount' => 'float',
            'approved_amount' => 'float',
        ];
    }

    public function supplier() { return $this->belongsTo(InventorySupplier::class, 'inventory_supplier_id'); }
    public function store() { return $this->belongsTo(InventoryStore::class, 'inventory_store_id'); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function items() { return $this->hasMany(InventoryPurchaseRequestItem::class); }
    public function purchase() { return $this->hasOne(InventoryPurchase::class); }
    public function financeApproval() { return $this->morphOne(FinanceApprovalRequest::class, 'source'); }
}
