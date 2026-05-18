<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NoticeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'title'          => $this->title,
            'message'        => $this->description ?? $this->message ?? null,
            'notice_date'    => $this->notice_date,
            'type'           => $this->type           ?? 'general',
            'target_role'    => $this->target_role    ?? 'all',
            'created_by'     => $this->created_by_name ?? null,  // joined column
            'published_at'   => $this->published_at instanceof \Carbon\Carbon
                                    ? $this->published_at->toDateTimeString()
                                    : $this->published_at,
            'created_at'     => $this->created_at instanceof \Carbon\Carbon
                                    ? $this->created_at->toDateTimeString()
                                    : $this->created_at,
        ];
    }
}
