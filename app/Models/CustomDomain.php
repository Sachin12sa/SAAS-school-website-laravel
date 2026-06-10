<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CustomDomain extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'origin_url', 'custom_domain',
        'domain_type', 'status', 'approved_at', 'approved_by',
        'rejection_reason',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public function statusBadge(): array
    {
        return match ($this->status) {
            'approved' => ['bg' => 'rgba(0,212,160,.12)',  'color' => '#00d4a0'],
            'rejected' => ['bg' => 'rgba(255,77,77,.12)',  'color' => '#ff4d4d'],
            default    => ['bg' => 'rgba(245,166,35,.12)', 'color' => '#f5a623'],
        };
    }
}