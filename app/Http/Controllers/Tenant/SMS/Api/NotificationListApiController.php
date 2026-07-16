<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\NoticeBoardModel;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mobile Notification API — unified inbox.
 *
 * Two streams are merged and returned as a single sorted list:
 *
 *  Stream A — "personal" notifications
 *    Source : Laravel `notifications` table (per-user rows)
 *    Written by: StudentAbsentNotification, FeeReminderNotification,
 *                SchoolAlertNotification (morning briefing, smart trigger push, etc.)
 *    Read state : per-row `read_at` timestamp
 *
 *  Stream B — "notice" notifications
 *    Source : notice_boards + notice_board_messages (school-wide)
 *    Filtered to the caller's user_type via message_to join
 *    Read state : user-level `notifications_last_read_at` timestamp
 *
 * Flutter uses `source` to pick the right icon/style:
 *   "personal" → category-specific icon (absent = red bell, fee = coin, etc.)
 *   "notice"   → megaphone icon
 *
 * Endpoints:
 *   GET  /api/v1/notifications              — merged inbox (optional ?type=unread)
 *   GET  /api/v1/notifications/unread-count — badge count (personal + notice combined)
 *   POST /api/v1/notifications/mark-read    — mark everything read
 */
class NotificationListApiController extends Controller
{
    use ApiResponse;

    /** Deep-link map: notification category → Flutter route */
    private const DEEP_LINKS = [
        'attendance'  => 'shikshara://attendance',
        'fee'         => 'shikshara://fees',
        'notice'      => 'shikshara://notices',
        'exam'        => 'shikshara://exams',
        'homework'    => 'shikshara://homework',
        'assignment'  => 'shikshara://homework',
        'emergency'   => 'shikshara://notices',
        'ai_briefing' => 'shikshara://dashboard',
        'general'     => 'shikshara://dashboard',
    ];

    /**
     * GET /api/v1/notifications
     *
     * Returns merged stream of personal alerts + school notices, newest first.
     * Optional query param: ?type=unread — only unread items.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user     = Auth::user();
            $lastRead = $user->notifications_last_read_at;
            $unreadOnly = $request->query('type') === 'unread';

            // ── Stream A: personal notifications from notifications table ─────────
            $personalQuery = $user->notifications()->latest();
            if ($unreadOnly) {
                $personalQuery->whereNull('read_at');
            }
            $personal = $personalQuery->limit(50)->get()
                ->map(fn ($n) => $this->formatPersonal($n));

            // ── Stream B: school notices targeted to this user's role ─────────────
            $noticeQuery = NoticeBoardModel::getRecordUserQuery((int) $user->user_type);
            $notices = $noticeQuery->orderByDesc('notice_boards.publish_date')
                ->limit(30)
                ->get()
                ->map(fn ($n) => $this->formatNotice($n, $lastRead));

            if ($unreadOnly) {
                $notices = $notices->filter(fn ($n) => ! $n['is_read']);
            }

            // ── Merge + sort by created_at desc ───────────────────────────────────
            $all = $personal->concat($notices)
                ->sortByDesc('_sort_ts')
                ->values()
                ->map(fn ($item) => collect($item)->except('_sort_ts')->all());

            return $this->success([
                'notifications' => $all->take(60)->values(),
                'total'         => $all->count(),
                'unread_count'  => $all->filter(fn ($n) => ! $n['is_read'])->count(),
            ]);

        } catch (\Throwable $e) {
            return $this->error('Failed to fetch notifications: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/notifications/unread-count
     *
     * Returns the total badge count: unread personal + unread notices.
     * Called frequently by Flutter to keep the bell badge current.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        try {
            $user     = Auth::user();
            $lastRead = $user->notifications_last_read_at;

            // Personal unread — exact row count
            $personalUnread = $user->unreadNotifications()->count();

            // Notice board unread — notices published after last read timestamp
            $noticeQuery = NoticeBoardModel::getRecordUserQuery((int) $user->user_type)
                ->where('notice_boards.publish_date', '<=', now()->toDateString());

            if ($lastRead) {
                $noticeQuery->where('notice_boards.publish_date', '>', $lastRead->toDateString());
            } else {
                // First-time user: treat last 7 days as unread
                $noticeQuery->where('notice_boards.publish_date', '>=', now()->subDays(7)->toDateString());
            }

            $noticeUnread = $noticeQuery->count();

            return $this->success([
                'unread_count'          => $personalUnread + $noticeUnread,
                'personal_unread_count' => $personalUnread,
                'notice_unread_count'   => $noticeUnread,
            ]);

        } catch (\Throwable $e) {
            return $this->error('Failed to fetch unread count: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/v1/notifications/mark-read
     *
     * Marks everything as read in both streams:
     *  - `notifications` table rows: read_at = now()
     *  - Notice board: notifications_last_read_at = now()
     *
     * Flutter calls this when the user opens the Notifications screen.
     * Badge drops to zero immediately.
     */
    public function markRead(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            // Mark all unread personal notifications as read
            $user->unreadNotifications()->update(['read_at' => now()]);

            // Stamp the notice board read point
            $user->update(['notifications_last_read_at' => now()]);

            return $this->success(message: 'All notifications marked as read.');

        } catch (\Throwable $e) {
            return $this->error('Failed to mark as read: ' . $e->getMessage(), 500);
        }
    }

    // ── Formatters ────────────────────────────────────────────────────────────

    /**
     * Format a row from the `notifications` table into the unified shape.
     * `data` is already decoded to array by Laravel (cast: 'array').
     */
    private function formatPersonal(object $notification): array
    {
        $data     = is_array($notification->data) ? $notification->data : (array) $notification->data;
        $category = $data['category'] ?? 'general';

        return [
            'id'         => $notification->id,          // UUID string
            'source'     => 'personal',
            'type'       => $category,
            'title'      => $data['title'] ?? 'Notification',
            'body'       => $data['body']  ?? null,
            'icon'       => $data['icon']  ?? 'bi-bell-fill',
            'tone'       => $data['tone']  ?? 'info',
            'deep_link'  => self::DEEP_LINKS[$category] ?? 'shikshara://dashboard',
            'meta'       => $data['meta']  ?? [],
            'is_read'    => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toIso8601String(),
            '_sort_ts'   => $notification->created_at,  // removed before response
        ];
    }

    /**
     * Format a NoticeBoardModel row into the unified shape.
     * Read state is determined against the user-level last-read timestamp.
     */
    private function formatNotice(object $notice, ?Carbon $lastRead): array
    {
        $publishedAt = $notice->publish_date
            ? Carbon::parse($notice->publish_date)
            : null;

        $isRead = $lastRead && $publishedAt
            ? $publishedAt->startOfDay()->lte($lastRead)
            : false;

        $preview = $notice->message
            ? mb_substr(strip_tags($notice->message), 0, 200)
            : null;

        return [
            'id'         => 'notice_' . $notice->id,   // prefixed to avoid UUID collision
            'source'     => 'notice',
            'type'       => 'notice',
            'title'      => $notice->title,
            'body'       => $preview,
            'icon'       => 'bi-megaphone-fill',
            'tone'       => 'info',
            'deep_link'  => 'shikshara://notices',
            'meta'       => ['notice_id' => $notice->id],
            'is_read'    => $isRead,
            'created_at' => $publishedAt?->toIso8601String(),
            '_sort_ts'   => $publishedAt,               // removed before response
        ];
    }
}
