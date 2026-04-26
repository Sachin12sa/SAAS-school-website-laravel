<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Designation extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function employees()
    {
        return $this->hasMany(User::class, 'designation_id');
    }

    public function hasPermission(string $key): bool
    {
        return in_array($key, $this->permissions ?? []);
    }
}
