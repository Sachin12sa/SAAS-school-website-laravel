<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AdmitCardTemplate extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'name', 'style', 'accent_color', 'page_layout', 'cards_per_page',
        'top_space', 'bottom_space', 'left_space', 'right_space',
        'show_photo', 'photo_style', 'photo_size',
        'show_roll_no', 'show_symbol_no', 'show_section', 'show_room', 'show_schedule',
        'header_content', 'instructions', 'signature_label',
        'logo_image', 'background_image', 'signature_image',
        'is_default', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'show_photo'     => 'boolean',
            'show_roll_no'   => 'boolean',
            'show_symbol_no' => 'boolean',
            'show_section'   => 'boolean',
            'show_room'      => 'boolean',
            'show_schedule'  => 'boolean',
            'is_default'     => 'boolean',
            'status'         => 'boolean',
        ];
    }

    public function logoUrl(): ?string
    {
        return $this->logo_image ? Storage::disk('public')->url($this->logo_image) : null;
    }

    public function signatureUrl(): ?string
    {
        return $this->signature_image ? Storage::disk('public')->url($this->signature_image) : null;
    }

    public function backgroundUrl(): ?string
    {
        return $this->background_image ? Storage::disk('public')->url($this->background_image) : null;
    }
}
