<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * WhatsApp Bot conversation session.
 *
 * Tracks the last N turns of conversation per phone number so that
 * subsequent messages feel contextual. Loaded/persisted by WhatsAppBotService.
 */
class WhatsappSession extends Model
{
    use HasTenantScope;

    protected $table = 'whatsapp_sessions';

    protected $fillable = [
        'tenant_id', 'phone_number', 'parent_id', 'history', 'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'history'         => 'array',
            'last_message_at' => 'datetime',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Keep only the last N turns to avoid context overflow. */
    public function appendTurn(string $role, string $content, int $keepLast = 6): void
    {
        $history   = $this->history ?? [];
        $history[] = ['role' => $role, 'content' => $content];

        // Trim to last keepLast turns (each turn = 1 message, user OR assistant)
        if (count($history) > $keepLast * 2) {
            $history = array_slice($history, -($keepLast * 2));
        }

        $this->history = $history;
    }
}
