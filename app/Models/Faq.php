<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'question', 'answer', 'sort_order', 'is_visible'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'sort_order' => 'integer'];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function scopeVisible($q) { return $q->where('is_visible', true)->orderBy('sort_order'); }
}