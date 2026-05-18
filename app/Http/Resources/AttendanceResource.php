<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    /** attendance_type integer → human-readable string */
    private static array $typeMap = [
        1 => 'present',
        2 => 'absent',
        3 => 'late',
        4 => 'half_day',
    ];

    public function toArray(Request $request): array
    {
        $type = $this->attendance_type;

        return [
            'id'         => $this->id,
            'student_id' => $this->student_id,
            'date'       => $this->attendance_date instanceof \Carbon\Carbon
                                ? $this->attendance_date->toDateString()
                                : substr((string) $this->attendance_date, 0, 10),
            'status'     => self::$typeMap[$type] ?? (string) $type,
            'class_id'   => $this->class_id   ?? null,
            'section_id' => $this->section_id ?? null,
            'note'       => $this->note       ?? null,
            'marked_by'  => $this->created_by ?? null,
        ];
    }
}
