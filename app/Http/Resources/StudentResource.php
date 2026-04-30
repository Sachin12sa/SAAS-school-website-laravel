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
        return [
            'id'               => $this->id,
            'name'             => trim($this->name . ' ' . ($this->last_name ?? '')),
            'admission_number' => $this->admission_number,
            'roll_number'      => $this->roll_number,
            'gender'           => $this->gender,
            'date_of_birth'    => $this->date_of_birth?->toDateString(),
            'blood_group'      => $this->blood_group,
            'mobile_number'    => $this->mobile_number,
            'avatar'           => $this->profileUrl(),
            'initials'         => $this->initials(),
            'class_name'       => $this->class_name ?? null,       // joined column
            'section_name'     => $this->section_name ?? null,     // joined column
            'session_name'     => $this->session_name ?? null,     // joined column
            'class_id'         => $this->class_id,
            'section_id'       => $this->section_id,
            'status'           => $this->status,
        ];
    }
}
