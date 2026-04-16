<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class TeacherWebsite extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'name', 'designation', 'department', 'bio',
        'photo', 'email', 'facebook', 'twitter', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'sort_order'  => 'integer',
        ];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function scopeFeatured($q) { return $q->where('is_featured', true); }
    public function scopeOrdered($q)  { return $q->orderBy('sort_order'); }
}