<?php

namespace App\Traits;

trait HasProfilePic
{
    /**
     * Absolute URL for the user's profile picture.
     * Always use url() (not asset()) so mobile API gets absolute path.
     */
    public function profileUrl(): string
    {
        // Storage-agnostic: works on the local 'public' disk AND on S3/Spaces in
        // production. Always absolute (Rule 5) — url() leaves a cloud disk's own
        // absolute URL untouched and prefixes the local disk's /storage path.
        // NOTE: exists() is a cheap stat locally but a network call on cloud
        // disks — revisit for avatar-heavy lists when moving to Spaces.
        if (!empty($this->profile_pic)) {
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            if ($disk->exists($this->profile_pic)) {
                return url($disk->url($this->profile_pic));
            }
        }
        return url('dist/assets/img/user.jpg');
    }

    /** Alias — backward-compatible with older Blade views. */
    public function getProfile(): string
    {
        return $this->profileUrl();
    }

    /** Initials for avatar fallback: "Sachin Adhikari" → "SA" */
    public function initials(): string
    {
        $parts = array_filter(explode(' ', trim($this->name . ' ' . ($this->last_name ?? ''))));
        return strtoupper(
            substr(reset($parts) ?: '?', 0, 1) .
            substr(end($parts), 0, 1)
        );
    }
}
