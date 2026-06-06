<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

/**
 * Single chat message for the mobile API.
 *
 * `is_mine` tells Flutter which side to render the bubble on.
 * All file URLs are absolute (url() helper) so they work from any domain.
 */
class ChatMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sender = $this->whenLoaded('sender');

        return [
            'id'                 => $this->id,
            'sender_id'          => $this->sender_id,
            'receiver_id'        => $this->receiver_id,
            'sender_name'        => $sender ? trim($sender->name . ' ' . $sender->last_name) : null,
            'sender_avatar'      => $sender ? $sender->profileUrl() : null,
            'message'            => $this->status == 2 ? null : ($this->message ?: null),
            'is_deleted'         => $this->status == 2,
            'file_url'           => $this->file ? url('storage/chat/' . $this->file) : null,
            'file_type'          => $this->file_type ?? null,
            'file_original_name' => $this->file_original_name ?? null,
            'is_read'            => (int) $this->status === 1,
            'is_mine'            => (int) $this->sender_id === (int) Auth::id(),
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
