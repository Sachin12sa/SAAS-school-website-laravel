<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * NoticeBoardMessageModel — audience rows for a notice.
 *
 * Child table of notice_boards. No own tenant_id needed — always queried
 * through notice_boards which carries HasTenantScope.
 */
class NoticeBoardMessageModel extends Model
{
    protected $table = 'notice_board_messages';

    protected $fillable = [
        'notice_board_id',
        'message_to',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function noticeBoard(): BelongsTo
    {
        return $this->belongsTo(NoticeBoardModel::class, 'notice_board_id');
    }

    // ── Static helpers ───────────────────────────────────────────────────────

    public static function getSingle($id)
    {
        return self::find($id);
    }
}
