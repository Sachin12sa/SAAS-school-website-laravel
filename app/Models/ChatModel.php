<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ChatModel extends Model
{
    use HasTenantScope;

    protected $table = 'chat';

    protected $fillable = [
        'tenant_id', 'sender_id', 'receiver_id',
        'message', 'file', 'file_type', 'file_original_name', 'status',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    // ── File helpers ──────────────────────────────────────────────────────────

    public function getFileUrl(): string
    {
        return !empty($this->file) ? url('storage/chat/' . $this->file) : '';
    }

    public function isImage(): bool
    {
        return $this->file_type === 'image';
    }

    public function getFile(): string   // backwards compat
    {
        return $this->getFileUrl();
    }

    // ── Contact list: one row per conversation partner, latest msg ────────────

    public static function getContactList(int $userId, string $search = '')
    {
        $query = self::with(['sender', 'receiver'])
            ->whereIn('id', function ($q) use ($userId) {
                $q->selectRaw('MAX(id)')
                  ->from('chat')
                  ->where('status', '!=', 2)           // not deleted
                  ->where(function ($inner) use ($userId) {
                      $inner->where('sender_id', $userId)
                            ->orWhere('receiver_id', $userId);
                  })
                  ->groupByRaw('IF(sender_id = ?, receiver_id, sender_id)', [$userId]);
            })
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search, $userId) {
                $q->whereHas('sender', function ($sq) use ($search, $userId) {
                    $sq->where('id', '!=', $userId)
                       ->where(fn ($s) => $s->where('name', 'like', "%$search%")
                                            ->orWhere('last_name', 'like', "%$search%"));
                })->orWhereHas('receiver', function ($sq) use ($search, $userId) {
                    $sq->where('id', '!=', $userId)
                       ->where(fn ($s) => $s->where('name', 'like', "%$search%")
                                            ->orWhere('last_name', 'like', "%$search%"));
                });
            });
        }

        return $query->get();
    }

    // ── Messages in a conversation ─────────────────────────────────────────────

    public static function getConversation(int $a, int $b, ?int $afterId = null)
    {
        $q = self::with(['sender'])
            ->where('status', '!=', 2)
            ->where(function ($q) use ($a, $b) {
                $q->where(fn ($x) => $x->where('sender_id', $a)->where('receiver_id', $b))
                  ->orWhere(fn ($x) => $x->where('sender_id', $b)->where('receiver_id', $a));
            })
            ->orderBy('id');

        if ($afterId) {
            $q->where('id', '>', $afterId);
        }

        return $q->get();
    }

    // ── Unread count per sender ────────────────────────────────────────────────

    public static function unreadFrom(int $senderId, int $receiverId): int
    {
        return self::where('sender_id', $senderId)
                   ->where('receiver_id', $receiverId)
                   ->where('status', 0)
                   ->count();
    }

    // ── Total unread for a user ────────────────────────────────────────────────

    public static function totalUnread(int $userId): int
    {
        return self::where('receiver_id', $userId)->where('status', 0)->count();
    }
}
