<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HomeworkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'description'  => $this->description ?? null,
            'subject'      => $this->subject_name ?? $this->subject?->name ?? null,
            'class'        => $this->class_name   ?? $this->class?->name   ?? null,
            'section'      => $this->section_name ?? null,
            'assigned_date'=> $this->assigned_date instanceof \Carbon\Carbon
                                  ? $this->assigned_date->toDateString()
                                  : $this->assigned_date,
            'due_date'     => $this->due_date instanceof \Carbon\Carbon
                                  ? $this->due_date->toDateString()
                                  : $this->due_date,
            'attachment'   => $this->file ? url(\Illuminate\Support\Facades\Storage::url($this->file)) : null,
            'submitted'    => (bool) ($this->submitted ?? false),
            'submission_status' => $this->submission_status ?? null,
        ];
    }
}
