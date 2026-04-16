<?php

namespace App\Traits;

/**
 * Extracted from your SMS User model's getProfile() method.
 * Add to: User model (replaces existing getProfile())
 *
 * Usage in blade: <img src="{{ $user->profileUrl() }}">
 * Or with component: <x-avatar :user="$student" />
 */
trait HasProfilePic
{
    public function profileUrl(): string
    {
        if (
            ! empty($this->profile_pic) &&
            file_exists(storage_path('app/public/' . $this->profile_pic))
        ) {
            return asset('storage/' . $this->profile_pic);
        }

        return asset('dist/assets/img/user.jpg');
    }

    /**
     * Initials for avatar fallback — "Sachin Adhikari" → "SA"
     */
    public function initials(): string
    {
        $parts = explode(' ', trim($this->name . ' ' . ($this->last_name ?? '')));
        return strtoupper(
            substr($parts[0] ?? '?', 0, 1) .
            substr(end($parts), 0, 1)
        );
    }
}