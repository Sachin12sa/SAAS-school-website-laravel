<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryPurchaseItem extends Model
{
    protected $fillable = [
        'inventory_purchase_id', 'inventory_product_id', 'unit_price',
        'quantity', 'discount', 'total_price',
    ];

    public function product()
    {
        return $this->belongsTo(InventoryProduct::class, 'inventory_product_id');
    }
}
