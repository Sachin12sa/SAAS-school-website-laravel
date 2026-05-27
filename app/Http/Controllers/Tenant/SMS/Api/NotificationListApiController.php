<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\NoticeBoardModel;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationListApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/notifications
     * Last 30 notices ordered by publish_date desc.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $notices = NoticeBoardModel::where('is_delete', 0)
                ->orderByDesc('publish_date')
                ->limit(30)
                ->get(['id', 'title', 'message', 'publish_date', 'notice_date']);

            $data = $notices->map(function ($notice) {
                return [
                    'id'           => $notice->id,
                    'title'        => $notice->title,
                    'message'      => mb_substr(strip_tags($notice->message ?? ''), 0, 120),
                    'type'         => 'notice',
                    'publish_date' => $notice->publish_date
                        ? \Carbon\Carbon::parse($notice->publish_date)->format('d M Y')
                        : null,
                    'is_read'      => false,
                    'icon'         => 'bell',
                ];
            });

            return $this->success(['notifications' => $data, 'total' => $data->count()]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch notifications: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/notifications/unread-count
     * Count of notices published in the last 7 days (used as badge count).
     */
    public function unreadCount(Request $request): JsonResponse
    {
        try {
            $count = NoticeBoardModel::where('is_delete', 0)
                ->where('publish_date', '>=', now()->subDays(7)->toDateString())
                ->where('publish_date', '<=', now()->toDateString())
                ->count();

            return $this->success(['unread_count' => $count]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch unread count: ' . $e->getMessage(), 500);
        }
    }
}
