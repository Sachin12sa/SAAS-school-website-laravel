<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A message from the public Contact page (central, not tenant-scoped).
 * Managed in Super Admin → Contact Messages.
 */
class ContactMessage extends Model
{
    protected $fillable = [
        'name', 'email', 'phone', 'school_name', 'subject', 'message',
        'is_read', 'read_at', 'ip',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function markRead(): void
    {
        if (! $this->is_read) {
            $this->update(['is_read' => true, 'read_at' => now()]);
        }
    }
}
