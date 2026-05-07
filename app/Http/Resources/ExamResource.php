<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'subject'      => $this->subject_name ?? $this->subject?->name ?? null,
            'class'        => $this->class_name  ?? $this->class?->name  ?? null,
            'section'      => $this->section_name ?? null,
            'exam_date'    => $this->exam_date instanceof \Carbon\Carbon
                                  ? $this->exam_date->toDateString()
                                  : $this->exam_date,
            'start_time'   => $this->start_time ?? null,
            'end_time'     => $this->end_time   ?? null,
            'total_marks'  => $this->total_marks  ?? null,
            'pass_marks'   => $this->pass_marks   ?? null,
            'obtained_marks'=> $this->obtained_marks ?? null,
            'grade'        => $this->grade        ?? null,
            'result'       => $this->result       ?? null,  // pass / fail
        ];
    }
}
