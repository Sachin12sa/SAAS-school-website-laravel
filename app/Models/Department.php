<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name'];

    public function employees()
    {
        return $this->hasMany(User::class, 'department_id');
    }
}
