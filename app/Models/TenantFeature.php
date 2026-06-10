<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class TenantFeature extends Model
{
    use HasTenantScope;

    protected $table = 'tenant_features';

    protected $fillable = [
        'tenant_id', 'feature', 'expires_at', 'granted_by', 'note',
    ];

    protected $casts = [
        'expires_at'  => 'datetime',
        'granted_at'  => 'datetime',
    ];

    // ── Scopes ────────────────────────────────────────────────────────────────

    /** Only features that have not yet expired. */
    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isActive(): bool
    {
        return is_null($this->expires_at) || $this->expires_at->isFuture();
    }

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->feature));
    }
}
