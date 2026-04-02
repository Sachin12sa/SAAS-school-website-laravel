<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class PageBlock extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'page_id', 'tenant_id', 'type', 'title', 'content',
        'image_path', 'settings', 'sort_order', 'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'settings'   => 'array',  // JSON decoded automatically
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function page() { return $this->belongsTo(Page::class); }
    public function tenant() { return $this->belongsTo(Tenant::class); }
}