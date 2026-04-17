<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlobalBroadcast extends Model
{
    protected $fillable = [
        'title', 'message', 'severity', 'expires_at', 'is_active', 'created_by',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_active'  => 'boolean',
    ];

    /**
     * Scope: only broadcasts that are active AND not expired.
     * Used by the banner in the tenant SMS layout.
     */
    public function scopeVisible($query)
    {
        return $query->where('is_active', true)
                     ->where(function ($q) {
                         $q->whereNull('expires_at')
                           ->orWhere('expires_at', '>', now());
                     });
    }

    /**
     * Get the latest active broadcast to show as a banner.
     */
    public static function getActiveBanner(): ?self
    {
        return static::visible()->latest()->first();
    }

    /**
     * Tailwind/inline style color for each severity.
     */
    public function severityColors(): array
    {
        return match ($this->severity) {
            'warning' => [
                'bg'     => 'rgba(245,166,35,.12)',
                'border' => 'rgba(245,166,35,.3)',
                'text'   => '#f5a623',
                'icon'   => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
            ],
            'danger' => [
                'bg'     => 'rgba(255,77,77,.12)',
                'border' => 'rgba(255,77,77,.3)',
                'text'   => '#ff4d4d',
                'icon'   => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
            ],
            default => [   // info
                'bg'     => 'rgba(0,212,160,.1)',
                'border' => 'rgba(0,212,160,.25)',
                'text'   => '#00d4a0',
                'icon'   => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            ],
        };
    }
}
