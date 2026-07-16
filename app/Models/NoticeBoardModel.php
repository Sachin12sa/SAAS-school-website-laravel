<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class NoticeBoardModel extends Model
{
    use HasTenantScope;

    protected $table = 'notice_boards';

    protected $fillable = [
        'tenant_id',
        'title',
        'notice_date',
        'publish_date',
        'message',
        'target_programs',
        'is_delete',
        'created_by',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function getMessage()
    {
        return $this->hasMany(NoticeBoardMessageModel::class, 'notice_board_id');
    }

    // ── Static helpers ───────────────────────────────────────────────────────

    public static function getSingle($id)
    {
        return self::find($id);
    }

    /**
     * Admin notice list with optional filters.
     * FIX: moved request() calls out of the model into the query builder chain.
     * Callers should pass $filters = $request->only([...]).
     *
     * @param  array{title?: string, notice_date?: string, publish_date?: string, message?: string} $filters
     */
    public static function getRecord(array $filters = [])
    {
        return self::select('notice_boards.*', 'users.name as created_by_name')
            ->join('users', 'users.id', '=', 'notice_boards.created_by')
            ->where('notice_boards.is_delete', 0)
            ->when(! empty($filters['title']),
                fn ($q) => $q->where('notice_boards.title', 'like', '%' . $filters['title'] . '%'))
            ->when(! empty($filters['notice_date']),
                fn ($q) => $q->whereDate('notice_boards.notice_date', $filters['notice_date']))
            ->when(! empty($filters['publish_date']),
                fn ($q) => $q->whereDate('notice_boards.publish_date', $filters['publish_date']))
            ->when(! empty($filters['message']),
                fn ($q) => $q->where('notice_boards.message', 'like', '%' . $filters['message'] . '%'))
            ->orderByDesc('notice_boards.id')
            ->paginate(10);
    }

    /** Last 5 notices for the admin dashboard. */
    public static function getRecordDashboard()
    {
        return self::orderByDesc('id')
            ->where('is_delete', 0)
            ->limit(5)
            ->get();
    }

    /**
     * Notices visible to a specific user type.
     *
     * @param  int   $message_to  user_type value (1 = admin, 2 = teacher, 3 = student, 4 = parent)
     * @param  array{title?: string, publish_date?: string, message?: string} $filters
     */
    /**
     * Paginated notices for a role — for Blade list views.
     * Returns a LengthAwarePaginator; do NOT chain query-builder methods onto it.
     * Use getRecordUserQuery() when you need to keep building the query.
     */
    public static function getRecordUser(int $message_to, array $filters = [])
    {
        return static::getRecordUserQuery($message_to, $filters)->paginate(10);
    }

    /**
     * Same query as getRecordUser() but returns the Builder, so callers can
     * add constraints/ordering before executing it.
     */
    public static function getRecordUserQuery(int $message_to, array $filters = [])
    {
        return self::select('notice_boards.*', 'users.name as created_by_name')
            ->join('users', 'users.id', '=', 'notice_boards.created_by')
            ->join('notice_board_messages', 'notice_board_messages.notice_board_id', '=', 'notice_boards.id')
            ->where('notice_board_messages.message_to', $message_to)
            ->where('notice_boards.publish_date', '<=', now()->toDateString())
            ->where('notice_boards.is_delete', 0)
            ->when(! empty($filters['title']),
                fn ($q) => $q->where('notice_boards.title', 'like', '%' . $filters['title'] . '%'))
            ->when(! empty($filters['publish_date']),
                fn ($q) => $q->whereDate('notice_boards.publish_date', $filters['publish_date']))
            ->when(! empty($filters['message']),
                fn ($q) => $q->where('notice_boards.message', 'like', '%' . $filters['message'] . '%'))
            ->orderByDesc('notice_boards.id')
            ->distinct();
    }
}
