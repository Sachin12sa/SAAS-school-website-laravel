<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryPurchaseRequestItem extends Model
{
    protected $fillable = [
        'inventory_purchase_request_id', 'inventory_product_id',
        'quantity', 'estimated_unit_price', 'notes',
    ];

    public function request() { return $this->belongsTo(InventoryPurchaseRequest::class, 'inventory_purchase_request_id'); }
    public function product() { return $this->belongsTo(InventoryProduct::class, 'inventory_product_id'); }
}
