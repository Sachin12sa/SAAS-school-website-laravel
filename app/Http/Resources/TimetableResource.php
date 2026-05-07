<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TimetableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'day'        => $this->day_name ?? $this->day ?? null,
            'subject'    => $this->subject_name ?? $this->subject?->name ?? null,
            'teacher'    => $this->teacher_name ?? $this->teacher?->name ?? null,
            'room'       => $this->room_number ?? null,
            'start_time' => $this->start_time,
            'end_time'   => $this->end_time,
            'class'      => $this->class_name  ?? $this->class?->name  ?? null,
            'section'    => $this->section_name ?? null,
        ];
    }
}
