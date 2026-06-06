<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persistent chat history for the Shikshara Copilot.
 *
 * Each row = one conversation (thread) for a specific admin user.
 * Messages are stored as a JSON array so we avoid N+1 joins while
 * keeping the model simple. The 20-turn cap keeps the JSON column lean.
 *
 * Schema: id, tenant_id, user_id, title, messages(JSON), message_count,
 *         model_preference, last_message_at, created_at, updated_at
 */
class AiCopilotConversation extends Model
{
    use HasTenantScope;

    protected $table = 'ai_copilot_conversations';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'title',
        'messages',
        'message_count',
        'model_preference',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'messages'        => 'array',
            'last_message_at' => 'datetime',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Append a single message turn.
     * Trims to the last $maxTurns exchanges (1 exchange = user + assistant).
     */
    public function appendTurn(string $role, string $content, int $maxTurns = 20): void
    {
        $messages   = $this->messages ?? [];
        $messages[] = [
            'role'    => $role,
            'content' => $content,
            'ts'      => now()->toIso8601String(),
        ];

        if (count($messages) > $maxTurns * 2) {
            $messages = array_slice($messages, -($maxTurns * 2));
        }

        $this->messages        = $messages;
        $this->message_count   = count(array_filter($messages, fn($m) => $m['role'] === 'user'));
        $this->last_message_at = now();
    }

    /**
     * Set title from the first user message (called once on first ask).
     * Truncates to 60 chars to keep the sidebar readable.
     */
    public function setTitleFromMessage(string $userMsg): void
    {
        if ($this->title !== 'New Conversation') {
            return;
        }

        $clean       = trim(strip_tags($userMsg));
        $this->title = mb_strlen($clean) > 60
            ? mb_substr($clean, 0, 57) . '...'
            : $clean;
    }

    /**
     * Return messages formatted for the AI API (role + content only, no ts).
     */
    public function getApiMessages(): array
    {
        return array_map(
            fn($m) => ['role' => $m['role'], 'content' => $m['content']],
            $this->messages ?? []
        );
    }

    /**
     * Return human-readable history for the Blade view.
     * Adds a formatted timestamp string for the UI.
     */
    public function getDisplayMessages(): array
    {
        return array_map(function ($m) {
            $ts = isset($m['ts'])
                ? \Carbon\Carbon::parse($m['ts'])->diffForHumans()
                : null;

            return [
                'role'    => $m['role'],
                'content' => $m['content'],
                'ts'      => $ts,
            ];
        }, $this->messages ?? []);
    }
}
