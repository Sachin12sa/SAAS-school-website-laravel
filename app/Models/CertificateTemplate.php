<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CertificateTemplate extends Model
{
    use HasTenantScope;

    protected $table = 'certificate_templates';

    protected $fillable = [
        'tenant_id', 'name', 'applicable_user', 'page_layout', 'photo_style', 'photo_size',
        'top_space', 'bottom_space', 'right_space', 'left_space',
        'signature_image', 'logo_image', 'background_image',
        'content', 'template_style', 'accent_color', 'text_color',
        'font_family', 'border_style', 'background_opacity',
        'status', 'is_delete', 'created_by',
    ];

    protected $casts = [
        'status' => 'boolean',
        'is_delete' => 'boolean',
        'photo_size' => 'integer',
        'top_space' => 'integer',
        'bottom_space' => 'integer',
        'right_space' => 'integer',
        'left_space' => 'integer',
        'background_opacity' => 'integer',
    ];

    public static function pageLayouts(): array
    {
        return [
            'A4_landscape' => 'A4 (Landscape)',
            'A4_portrait' => 'A4 (Portrait)',
            'A5_landscape' => 'A5 (Landscape)',
            'A5_portrait' => 'A5 (Portrait)',
        ];
    }

    public static function applicableUsers(): array
    {
        return [
            'student' => 'Student',
            'employee' => 'Employee',
        ];
    }

    public function scopeNotDeleted(Builder $query): Builder
    {
        return $query->where('is_delete', 0);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->notDeleted()->where('status', 1);
    }

    public static function getRecord()
    {
        return self::notDeleted()->orderByDesc('created_at')->get();
    }

    public static function getActive($applicableUser = null)
    {
        $q = self::active();
        if ($applicableUser) {
            $q->where('applicable_user', $applicableUser);
        }
        return $q->orderBy('name')->get();
    }

    public static function getSingle($id)
    {
        return self::find($id);
    }

    public function getPageLayoutLabelAttribute(): string
    {
        return self::pageLayouts()[$this->page_layout] ?? (string) $this->page_layout;
    }

    public function getApplicableUserLabelAttribute(): string
    {
        return self::applicableUsers()[$this->applicable_user] ?? ucfirst((string) $this->applicable_user);
    }

    public function imageUrl(string $field): ?string
    {
        return $this->{$field} ? Storage::disk('public')->url($this->{$field}) : null;
    }
}
