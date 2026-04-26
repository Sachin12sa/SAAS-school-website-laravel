<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class StaffLeaveCategory extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'designation_id', 'name', 'role', 'days', 'status'];

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }
}
