<?php

namespace App\Models\Finance;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DocumentTemplate extends Model
{
    use HasTenantScope;

    protected $table = 'document_templates';

    protected $fillable = [
        'tenant_id', 'template_type', 'name',
        'layout_config', 'is_default', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'layout_config' => 'array',
            'is_default'    => 'boolean',
            'is_active'     => 'boolean',
        ];
    }

    public function scopeDefaultFor(Builder $query, string $type): Builder
    {
        return $query->where('template_type', $type)
            ->where('is_default', true)
            ->where('is_active', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('template_type', $type);
    }

    // ── Defaults for layout config ───────────────────────────────────────────

    public static function defaultLayoutConfig(): array
    {
        return [
            'show_logo'          => true,
            'show_school_address'=> true,
            'show_student_photo' => false,
            'show_bank_details'  => true,
            'show_qr_code'       => true,
            'primary_color'      => '#1d4ed8',
            'footer_text'        => 'Thank you for your payment.',
            'columns'            => ['description', 'amount', 'discount', 'net'],
        ];
    }
}
