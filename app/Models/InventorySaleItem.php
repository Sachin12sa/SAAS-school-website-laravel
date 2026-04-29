<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventorySaleItem extends Model
{
    protected $fillable = [
        'inventory_sale_id', 'inventory_category_id', 'inventory_product_id',
        'unit_price', 'quantity', 'discount', 'total_price',
    ];

    public function product()
    {
        return $this->belongsTo(InventoryProduct::class, 'inventory_product_id');
    }

    public function category()
    {
        return $this->belongsTo(InventoryCategory::class, 'inventory_category_id');
    }
}
