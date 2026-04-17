<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsSlider extends Model
{
    use HasTenantScope;

    protected $table = 'cms_sliders';

    protected $fillable = [
        'tenant_id', 'title', 'btn_text_1', 'btn_url_1',
        'btn_text_2', 'btn_url_2', 'description',
        'position', 'photo', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
}
