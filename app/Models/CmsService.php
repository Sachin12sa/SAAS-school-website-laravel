<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsService extends Model
{
    use HasTenantScope;

    protected $table = 'cms_services';

    protected $fillable = [
        'tenant_id', 'title', 'icon', 'description', 'sort_order',
    ];

    protected $casts = ['sort_order' => 'integer'];

    public function tenant() { return $this->belongsTo(Tenant::class); }
}
