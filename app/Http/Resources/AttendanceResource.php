<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'student_id' => $this->student_id,
            'date'       => $this->date instanceof \Carbon\Carbon
                                ? $this->date->toDateString()
                                : substr((string) $this->date, 0, 10),
            'status'     => $this->status,   // present / absent / late / half_day
            'note'       => $this->note ?? null,
            'marked_by'  => $this->marked_by ?? null,
        ];
    }
}
