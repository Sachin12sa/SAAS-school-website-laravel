<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CustomForm extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id','name','slug','purpose','description','fields','settings','is_active','created_by'];

    protected function casts(): array
    {
        return ['fields'=>'array','settings'=>'array','is_active'=>'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $form) {
            if (blank($form->slug)) {
                $base = Str::slug($form->name) ?: 'form';
                $slug = $base;
                $suffix = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$suffix++;
                }
                $form->slug = $slug;
            }
        });
    }

    public function submissions()
    {
        return $this->hasMany(CustomFormSubmission::class);
    }
}
