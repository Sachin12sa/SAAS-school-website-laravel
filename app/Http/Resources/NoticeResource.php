<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NoticeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'message'     => $this->message,
            'type'        => $this->type ?? 'general',
            'target_role' => $this->target_role ?? 'all',
            'published_at'=> $this->published_at?->toDateTimeString(),
            'created_at'  => $this->created_at?->toDateTimeString(),
        ];
    }
}
