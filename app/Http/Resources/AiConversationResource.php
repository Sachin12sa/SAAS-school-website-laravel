<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Represents one AI Copilot conversation in the mobile list.
 *
 * The `messages` array is transformed to include only role + content + ts
 * (no internal metadata) so Flutter can render a full chat replay.
 *
 * `$this->resource` is an AiCopilotConversation model row.
 */
class AiConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Build the safe messages array (role, content, timestamp only)
        $messages = collect($this->messages ?? [])->map(fn (array $m) => [
            'role'    => $m['role'],
            'content' => $m['content'],
            'ts'      => $m['ts'] ?? null,
        ])->values()->all();

        return [
            'id'            => $this->id,
            'title'         => $this->title,
            'message_count' => $this->message_count ?? 0,
            'messages'      => $messages,
            'updated_at'    => $this->updated_at?->toIso8601String(),
        ];
    }
}
