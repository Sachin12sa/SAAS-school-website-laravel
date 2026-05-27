<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AddonCatalog extends Model
{
    protected $table = 'addon_catalog';

    protected $fillable = [
        'slug', 'name', 'description', 'features',
        'price', 'currency', 'billing_interval',
        'badge', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'features'  => 'array',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function formattedPrice(): string
    {
        return 'NPR ' . number_format($this->price) . '/' . $this->billing_interval;
    }
}
