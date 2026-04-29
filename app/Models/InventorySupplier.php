<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventorySupplier extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'contact_number', 'email', 'company_name', 'product_list', 'address'];
}
