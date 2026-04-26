<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class AccessRole extends Model
{
    use HasTenantScope;

    protected $table = 'access_roles';

    protected $fillable = ['tenant_id', 'name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    public function hasPermission(string $key): bool
    {
        return in_array($key, $this->permissions ?? []);
    }

    public function employees()
    {
        return $this->hasMany(User::class, 'access_role_id');
    }
}
