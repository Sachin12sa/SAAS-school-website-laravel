<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class InventoryUnit extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name'];
}
