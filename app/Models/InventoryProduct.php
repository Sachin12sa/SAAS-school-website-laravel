<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventoryProduct extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'inventory_category_id', 'purchase_unit_id', 'sale_unit_id',
        'name', 'code', 'unit_ratio', 'purchase_price', 'sale_price', 'stock_qty', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'unit_ratio' => 'decimal:4',
            'purchase_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock_qty' => 'decimal:2',
        ];
    }

    public function category()
    {
        return $this->belongsTo(InventoryCategory::class, 'inventory_category_id');
    }

    public function purchaseUnit()
    {
        return $this->belongsTo(InventoryUnit::class, 'purchase_unit_id');
    }

    public function saleUnit()
    {
        return $this->belongsTo(InventoryUnit::class, 'sale_unit_id');
    }
}
