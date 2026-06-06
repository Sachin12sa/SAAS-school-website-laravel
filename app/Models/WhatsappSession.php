<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

/**
 * WhatsApp Bot conversation session.
 *
 * One row per unique phone number per tenant.
 * Stores the last N turns of conversation history as JSON so replies feel contextual.
 * Admin can view all sessions via the WhatsApp Bot admin panel.
 */
class WhatsappSession extends Model
{
    use HasTenantScope;

    protected $table = 'whatsapp_sessions';

    protected $fillable = [
        'tenant_id', 'phone_number', 'parent_id', 'history', 'last_message_at', 'bot_paused_until',
    ];

    protected function casts(): array
    {
        return [
            'history'          => 'array',
            'last_message_at'  => 'datetime',
            'bot_paused_until' => 'datetime',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Keep only the last $keepLast exchange pairs to avoid context overflow. */
    public function appendTurn(string $role, string $content, int $keepLast = 8): void
    {
        $history   = $this->history ?? [];
        $history[] = [
            'role'    => $role,
            'content' => $content,
            'ts'      => now()->toIso8601String(),
        ];

        if (count($history) > $keepLast * 2) {
            $history = array_slice($history, -($keepLast * 2));
        }

        $this->history = $history;
    }

    // ── Computed attributes ───────────────────────────────────────────────────

    /** Total message turns in history. */
    public function getMessageCountAttribute(): int
    {
        return count($this->history ?? []);
    }

    /** Number of user→bot exchanges. */
    public function getExchangeCountAttribute(): int
    {
        return (int) floor($this->message_count / 2);
    }

    /** Preview text from the last message (truncated). */
    public function getLastMessagePreviewAttribute(): string
    {
        $history = $this->history ?? [];
        if (empty($history)) {
            return 'No messages yet';
        }
        $last = end($history);
        $text = $last['content'] ?? '';
        return mb_strlen($text) > 80 ? mb_substr($text, 0, 77) . '…' : $text;
    }

    /** Role of the last message sender. */
    public function getLastMessageRoleAttribute(): string
    {
        $history = $this->history ?? [];
        if (empty($history)) return 'user';
        return end($history)['role'] ?? 'user';
    }

    /** Display name — parent's name if linked, otherwise phone number. */
    public function getDisplayNameAttribute(): string
    {
        return $this->parent?->name ?? $this->phone_number;
    }

    /** True when last message was within the last 30 minutes. */
    public function getIsActiveAttribute(): bool
    {
        return $this->last_message_at
            && $this->last_message_at->gte(now()->subMinutes(30));
    }

    /** True when an admin has paused the bot (within the pause window). */
    public function getIsBotPausedAttribute(): bool
    {
        return $this->bot_paused_until
            && $this->bot_paused_until->isFuture();
    }

    /**
     * Pause the bot for $hours hours (call after admin sends a reply).
     * Also updates last_message_at and saves.
     */
    public function pauseBot(int $hours = 2): void
    {
        $this->bot_paused_until = now()->addHours($hours);
        $this->last_message_at  = now();
        $this->save();
    }

    /** 1–2 char initials for the avatar circle. */
    public function getAvatarInitialsAttribute(): string
    {
        if ($this->parent?->name) {
            $parts = explode(' ', trim($this->parent->name));
            $first = mb_strtoupper(mb_substr($parts[0], 0, 1));
            $second = isset($parts[1]) ? mb_strtoupper(mb_substr($parts[1], 0, 1)) : '';
            return $first . $second;
        }
        $digits = preg_replace('/\D/', '', $this->phone_number);
        return mb_substr($digits ?: '??', -2);
    }
}
