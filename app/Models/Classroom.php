<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'type',
        'capacity',
        'is_shared',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_shared' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
