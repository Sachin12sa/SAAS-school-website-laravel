<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Used by teacher & admin to view student lists.
 * Deliberately excludes sensitive fields not needed for attendance/marks.
 */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Helper: read a date column bypassing the Eloquent cast so Carbon never
        // sees '0000-00-00' (which it cannot parse and throws InvalidFormatException).
        $safeDate = function (string $col): ?string {
            $raw = $this->getRawOriginal($col);
            if (! $raw || str_starts_with((string) $raw, '0000-00-00')) return null;
            return substr((string) $raw, 0, 10);
        };

        // profileUrl() is pure-PHP (file_exists + url()), but wrap defensively
        try {
            $avatar = $this->profileUrl();
        } catch (\Throwable $e) {
            $avatar = null;
        }

        return [
            'id'               => $this->id,
            'name'             => trim($this->name . ' ' . ($this->last_name ?? '')),
            'admission_number' => $this->admission_number,
            'roll_number'      => $this->roll_number,
            'gender'           => $this->gender,
            // Guard every date-casted field — Carbon throws on '0000-00-00'
            'date_of_birth'    => $safeDate('date_of_birth'),
            'admission_date'   => $safeDate('admission_date'),
            'date_of_joining'  => $safeDate('date_of_joining'),
            'blood_group'      => $this->blood_group,
            'mobile_number'    => $this->mobile_number,
            'avatar'           => $avatar,
            'initials'         => $this->initials(),
            // class_name / section_name may come from JOIN columns (list view)
            // or from the eager-loaded relations (detail view)
            'class_name'       => $this->class_name   ?? $this->myClass?->name  ?? null,
            'section_name'     => $this->section_name ?? $this->section?->name  ?? null,
            'session_name'     => $this->session_name ?? null,
            'class_id'         => $this->class_id,
            'section_id'       => $this->section_id,
            'status'           => $this->status,
        ];
    }
}
