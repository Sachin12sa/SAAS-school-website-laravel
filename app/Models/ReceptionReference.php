<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceptionReference extends Model
{
    use HasTenantScope, SoftDeletes;

    public const TYPES = [
        'reference' => 'Reference',
        'response' => 'Response',
        'calling_purpose' => 'Calling Purpose',
        'visiting_purpose' => 'Visiting Purpose',
        'complaint_type' => 'Complaint Type',
    ];

    protected $fillable = [
        'tenant_id',
        'type',
        'name',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
