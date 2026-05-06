<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'menu_id', 'tenant_id', 'title', 'url', 'target', 'parent_id', 'sort_order',
        'is_visible', 'template_key',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function menu() { return $this->belongsTo(Menu::class); }

    public function parent() { return $this->belongsTo(MenuItem::class, 'parent_id'); }

    // Child items (for dropdowns)
    public function children()
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order');
    }
}
