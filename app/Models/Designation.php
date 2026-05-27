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
        $permissions = $this->permissions ?? [];

        if (! is_array($permissions)) {
            return false;
        }

        if (! array_key_exists($key, \App\Support\PermissionList::all())) {
            return false;
        }

        return array_is_list($permissions)
            ? in_array($key, $permissions, true)
            : (bool) ($permissions[$key] ?? false);
    }
}
