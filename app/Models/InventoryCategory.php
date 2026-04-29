<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventoryCategory extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name'];

    public function products()
    {
        return $this->hasMany(InventoryProduct::class);
    }
}
