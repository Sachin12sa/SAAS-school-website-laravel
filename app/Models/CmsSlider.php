<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsSlider extends Model
{
    use HasTenantScope;

    protected $table = 'cms_sliders';

    protected $fillable = [
        'tenant_id', 'page_slug', 'title', 'btn_text_1', 'btn_url_1',
        'btn_text_2', 'btn_url_2', 'description',
        'position', 'photo', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }

    /** Slides for a given page hero ('home', 'about', 'programs', …). */
    public function scopeForPage($q, ?string $slug)
    {
        return $q->where('page_slug', $slug ?: 'home');
    }

    public function scopeActive($q) { return $q->where('is_active', true); }

    public function scopeOrdered($q) { return $q->orderBy('sort_order')->orderByDesc('id'); }

    /** A slide is worth showing if it has any content (not a blank, half-added row). */
    public function hasContent(): bool
    {
        return filled($this->title) || filled($this->description) || filled($this->photo)
            || filled($this->btn_text_1) || filled($this->btn_text_2);
    }
}
