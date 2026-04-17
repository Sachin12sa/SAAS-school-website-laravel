<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'author_name', 'surname', 'author_title', 'avatar',
        'content', 'rating', 'is_featured',
    ];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'rating' => 'integer'];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function scopeFeatured($q) { return $q->where('is_featured', true); }
}