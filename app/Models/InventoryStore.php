<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventoryStore extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'code', 'mobile_no', 'address', 'description'];
}
