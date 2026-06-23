<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class HomeworkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'title'           => $this->title,
            'task_type'       => $this->task_type       ?? null,
            'class'           => $this->classRoom?->name ?? $this->class_name ?? null,
            'section'         => $this->section?->name    ?? $this->section_name ?? null,
            'subject'         => $this->subject?->name    ?? $this->subject_name ?? null,
            'homework_date'   => $this->homework_date instanceof \Carbon\Carbon
                                     ? $this->homework_date->toDateString()
                                     : $this->homework_date,
            'submission_date' => $this->submission_date instanceof \Carbon\Carbon
                                     ? $this->submission_date->toDateString()
                                     : $this->submission_date,
            'max_marks'       => $this->max_marks ?? null,
            'created_by'      => $this->createdBy
                                     ? trim($this->createdBy->name . ' ' . ($this->createdBy->last_name ?? ''))
                                     : null,
            // Full details — always included (null when not loaded)
            'description'     => $this->description   ?? null,
            'document_file'   => $this->document_file ? $this->fileUrl((string) $this->document_file) : null,
            'grading_mode'    => $this->grading_mode  ?? null,
            'weightage'       => $this->weightage      ?? null,
            'submitted'       => (bool) ($this->submitted ?? false),
            'submission_status' => $this->submission_status ?? null,
        ];
    }

    private function fileUrl(string $path): string
    {
        // Rule 5: file URLs must be absolute via url() (not asset()) so the mobile
        // app resolves them correctly regardless of ASSET_URL/CDN config.
        return str_contains($path, '/')
            ? url(Storage::url($path))
            : url('upload/homework/' . $path);
    }
}
