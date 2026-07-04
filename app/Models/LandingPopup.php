<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A popup banner on the public landing site (central, not tenant-scoped).
 *
 * Two display modes, decided by content: with an image it renders as an
 * image popup (photo does the talking); without one it renders as a text
 * card (heading + body + CTA). Only one popup is active at a time —
 * activating one deactivates the rest.
 */
class LandingPopup extends Model
{
    protected $fillable = [
        'name', 'badge', 'heading', 'body', 'image_path', 'cta_label', 'cta_url',
        'is_active', 'starts_at', 'ends_at', 'frequency_hours',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'frequency_hours' => 'integer',
    ];

    protected static function booted(): void
    {
        // Popup changed → home-page data cache is stale.
        $bust = fn () => \App\Http\Controllers\Central\LandingController::bustCache();
        static::saved($bust);
        static::deleted($bust);
    }

    /** The popup the public site should show right now, or null. */
    public static function current(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->latest('updated_at')
            ->first();
    }

    /** Absolute URL for the uploaded image (mobile-safe: url(), never asset()). */
    public function imageUrl(): ?string
    {
        return $this->image_path ? url(Storage::url($this->image_path)) : null;
    }

    /** Frontend key — changes whenever the popup is edited, so visitors see updates. */
    public function dismissKey(): string
    {
        return 'shk_popup_'.$this->id.'_'.$this->updated_at?->timestamp;
    }

    public function deleteImage(): void
    {
        if ($this->image_path) {
            Storage::disk('public')->delete($this->image_path);
        }
    }
}
