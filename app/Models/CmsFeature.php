<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsFeature extends Model
{
    use HasTenantScope;

    protected $table = 'cms_features';

    protected $fillable = [
        'tenant_id', 'title', 'icon', 'btn_text', 'btn_url',
        'description', 'sort_order',
    ];

    protected $casts = ['sort_order' => 'integer'];

    public function tenant() { return $this->belongsTo(Tenant::class); }
}
