<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class IdCardTemplate extends Model
{
    use HasTenantScope;

    protected $table = 'id_card_templates';

    protected $fillable = [
        'tenant_id', 'name', 'applicable_user', 'layout_width', 'layout_height',
        'photo_style', 'photo_size', 'top_space', 'bottom_space',
        'left_space', 'right_space', 'signature_image', 'logo_image',
        'background_image', 'accent_color', 'text_color', 'extra_content',
        'status', 'is_delete',
    ];

    protected $casts = [
        'status' => 'boolean',
        'is_delete' => 'boolean',
        'layout_width' => 'decimal:2',
        'layout_height' => 'decimal:2',
        'photo_size' => 'integer',
        'top_space' => 'integer',
        'bottom_space' => 'integer',
        'left_space' => 'integer',
        'right_space' => 'integer',
    ];

    public static function applicableUsers(): array
    {
        return [
            'student' => 'Student',
            'staff' => 'Staff',
            'teacher' => 'Teacher',
            'admin' => 'Admin',
            'accountant' => 'Accountant',
            'librarian' => 'Librarian',
        ];
    }

    public function scopeNotDeleted(Builder $query): Builder
    {
        return $query->where('is_delete', 0);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->notDeleted()->where(function (Builder $query) {
            $query->where('status', 1)->orWhereNull('status');
        });
    }

    public static function getAll()
    {
        return self::notDeleted()->orderByDesc('id')->get();
    }

    public static function getForUser($applicableUser)
    {
        return self::active()
            ->where('applicable_user', $applicableUser)
            ->orderByDesc('id')
            ->get();
    }

    public static function getForStaff()
    {
        return self::active()
            ->whereIn('applicable_user', ['staff', 'teacher', 'admin', 'accountant', 'librarian'])
            ->orderByDesc('id')
            ->get();
    }

    public static function getSingle($id)
    {
        return self::find($id);
    }

    public function getLayoutLabelAttribute(): string
    {
        return "Width {$this->layout_width}mm × Height {$this->layout_height}mm";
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
