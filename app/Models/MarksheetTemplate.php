<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class MarksheetTemplate extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'name',
        'page_layout',
        'photo_style',
        'photo_size',
        'top_space',
        'bottom_space',
        'left_space',
        'right_space',
        'header_content',
        'footer_content',
        'left_signature',
        'middle_signature',
        'right_signature',
        'logo_image',
        'background_image',
        'enabled_sections',
        'status',
        'created_by',
    ];

    protected $casts = [
        'enabled_sections' => 'array',
        'status' => 'boolean',
    ];
}
