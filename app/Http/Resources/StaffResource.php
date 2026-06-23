<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Staff (employee) shape for the mobile API.
 *
 * Mirrors the field contract StaffApiController has always returned — extracted
 * into a Resource so the shape lives in one place and can be reused/tested.
 * Reference pattern for converting other API endpoints as the Flutter client
 * is built and each shape can be validated against a real consumer.
 */
class StaffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // getRawOriginal avoids a Carbon crash on legacy '0000-00-00' dates.
        $rawDate  = $this->getRawOriginal('joining_date');
        $joinDate = ($rawDate && $rawDate !== '0000-00-00')
            ? substr((string) $rawDate, 0, 10)
            : null;

        // profileUrl() returns an absolute URL (Rule 5) and falls back to a
        // default avatar; guard against any storage edge case.
        try {
            $avatar = $this->profileUrl();
        } catch (\Throwable $e) {
            $avatar = null;
        }

        return [
            'id'          => $this->id,
            'name'        => trim($this->name . ' ' . ($this->last_name ?? '')),
            'email'       => $this->email,
            'phone'       => $this->mobile_number,
            // Output key stays 'designation' (mobile contract); source column was
            // renamed designation -> staff_role (migration 2026_05_19_110000).
            'designation' => $this->staff_role ?? 'teacher',
            'join_date'   => $joinDate,
            'is_active'   => (bool) ($this->status == 1),
            'avatar'      => $avatar,
        ];
    }
}
