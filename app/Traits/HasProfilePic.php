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
        if (!empty($this->profile_pic)
            && file_exists(storage_path('app/public/' . $this->profile_pic))
        ) {
            return url('storage/' . $this->profile_pic);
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
