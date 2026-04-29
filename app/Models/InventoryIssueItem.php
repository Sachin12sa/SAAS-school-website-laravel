<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryIssueItem extends Model
{
    protected $fillable = [
        'inventory_issue_id', 'inventory_category_id', 'inventory_product_id', 'quantity',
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
