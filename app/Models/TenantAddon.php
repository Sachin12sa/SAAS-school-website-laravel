<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class TenantAddon extends Model
{
    use HasTenantScope;

    protected $table = 'tenant_addons';

    protected $fillable = [
        'tenant_id', 'addon_slug', 'price_paid', 'currency',
        'starts_at', 'expires_at', 'status',
        'payment_method', 'payment_reference',
        'granted_by', 'note',
        'settings',
    ];

    protected $casts = [
        'starts_at'  => 'datetime',
        'expires_at' => 'datetime',
        'settings'   => 'array',
    ];

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });
    }

    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === 'active'
            && (is_null($this->expires_at) || $this->expires_at->isFuture());
    }

    public function catalog(): ?AddonCatalog
    {
        return AddonCatalog::where('slug', $this->addon_slug)->first();
    }
}
