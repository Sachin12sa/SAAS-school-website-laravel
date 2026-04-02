<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'slug'];

    public function newsPosts()
    {
        return $this->belongsToMany(NewsPost::class, 'news_post_tag');
    }
}