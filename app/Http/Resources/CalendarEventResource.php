<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CalendarEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description ?? null,
            'color'       => $this->color        ?? '#3b82f6',
            'start_date'  => $this->start_date instanceof \Carbon\Carbon
                                 ? $this->start_date->toDateString()
                                 : $this->start_date,
            'end_date'    => $this->end_date instanceof \Carbon\Carbon
                                 ? $this->end_date->toDateString()
                                 : $this->end_date,
            'start_time'  => $this->start_time ?? null,
            'end_time'    => $this->end_time   ?? null,
            'all_day'     => (bool) ($this->all_day ?? true),
            'category'    => $this->category   ?? null,
        ];
    }
}
