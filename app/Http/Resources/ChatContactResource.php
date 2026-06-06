<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * One row in the chat contact/conversation list.
 *
 * `$this->resource` is a ChatModel row — the most recent message in
 * a conversation. We derive the "partner" (the other person) from
 * sender_id vs receiver_id relative to the authenticated user.
 */
class ChatContactResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me      = (int) Auth::id();
        $isMe    = (int) $this->sender_id === $me;
        $partner = $isMe
            ? $this->whenLoaded('receiver')
            : $this->whenLoaded('sender');

        // Safely resolve the partner from whichever relationship is loaded
        $partnerModel = $isMe
            ? ($this->relationLoaded('receiver') ? $this->receiver : null)
            : ($this->relationLoaded('sender')   ? $this->sender   : null);

        $roleLabel = $partnerModel ? match ((int) ($partnerModel->user_type ?? 0)) {
            1 => 'Admin',
            2 => 'Teacher',
            3 => 'Student',
            4 => 'Parent',
            5 => 'Accountant',
            6 => 'Librarian',
            default => 'User',
        } : null;

        // Preview: show file icon if no text
        $preview = null;
        if ($this->status != 2) {
            if ($this->message) {
                $preview = Str::limit($this->message, 60);
            } elseif ($this->file_type === 'image') {
                $preview = '📷 Photo';
            } elseif ($this->file_type === 'pdf') {
                $preview = '📄 PDF';
            } elseif ($this->file) {
                $preview = '📎 File';
            }
        }

        return [
            'partner_id'     => $partnerModel?->id,
            'partner_name'   => $partnerModel ? trim($partnerModel->name . ' ' . $partnerModel->last_name) : null,
            'partner_avatar' => $partnerModel?->profileUrl(),
            'partner_role'   => $roleLabel,
            'last_message'   => $preview,
            'last_message_at'=> $this->created_at?->toIso8601String(),
            'is_mine'        => $isMe,
            'unread_count'   => $this->unread_count ?? 0,   // appended in controller
        ];
    }
}
