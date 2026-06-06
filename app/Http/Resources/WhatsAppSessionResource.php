<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Formats a WhatsappSession for the parent mobile app.
 *
 * Only exposes the `history` (public conversation turns) and metadata —
 * never the raw session ID or bot_paused state which is an admin concern.
 *
 * `$this->resource` is a WhatsappSession model row.
 * `history` is a JSON array of turns: [{role, content, sender?, ts?}, ...]
 */
class WhatsAppSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Transform raw history turns into clean mobile-friendly format
        $messages = collect($this->history ?? [])->map(function (array $turn) {
            $role    = $turn['role'] ?? 'user';
            $sender  = $turn['sender'] ?? ($role === 'user' ? 'parent' : 'bot');

            return [
                'role'    => $role,           // 'user' | 'assistant'
                'sender'  => $sender,          // 'parent' | 'bot' | 'admin'
                'content' => $turn['content'] ?? '',
                'ts'      => $turn['ts'] ?? null,
            ];
        })->values()->all();

        return [
            'connected'       => true,
            'phone_number'    => $this->phone_number,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'messages'        => $messages,
            'message_count'   => count($messages),
        ];
    }
}
