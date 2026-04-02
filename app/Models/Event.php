<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'title', 'slug', 'description', 'featured_image',
        'venue', 'start_date', 'end_date', 'is_featured', 'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date'  => 'datetime',
            'end_date'    => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }

    // Scopes
    public function scopeUpcoming($q) {
        return $q->where('status', 'upcoming')
                 ->where('start_date', '>=', now())
                 ->orderBy('start_date');
    }
    public function scopeFeatured($q) { return $q->where('is_featured', true); }
}