<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NoticeResource;
use App\Models\NoticeBoardModel;
use App\Services\NoticeBoardNotificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoticeApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly NoticeBoardNotificationService $notifService,
    ) {}

    /**
     * GET /api/v1/notices
     * Returns paginated notice board entries, newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $query = NoticeBoardModel::select(
                'notice_boards.*',
                'users.name as created_by_name'
            )
            ->join('users', 'users.id', '=', 'notice_boards.created_by')
            ->orderByDesc('notice_boards.id');

        if ($request->filled('search')) {
            $query->where('notice_boards.title', 'like', '%' . $request->input('search') . '%');
        }

        if ($request->filled('date')) {
            $query->whereDate('notice_boards.notice_date', $request->input('date'));
        }

        $perPage = min((int) $request->input('per_page', 15), 50);
        $notices = $query->paginate($perPage);

        return $this->paginated($notices->through(fn ($n) => new NoticeResource($n)));
    }

    /**
     * POST /api/v1/notices
     * Admin / Teacher can post a new notice.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('You do not have permission to post notices.', 403);
        }

        $request->validate([
            'title'   => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
        ]);

        $notice = NoticeBoardModel::create([
            'tenant_id'    => tenant('id'),
            'title'        => $request->input('title'),
            'message'      => $request->input('message'),
            'notice_date'  => now()->toDateString(),
            'publish_date' => now()->toDateString(),
            'is_delete'    => 0,
            'created_by'   => $user->id,
        ]);

        // Dispatch push notifications: all roles by default (1=admin, 2=teacher, 3=student, 4=parent)
        // API-posted notices go to everyone unless the request specifies a `message_to` array.
        $messageTo = $request->input('message_to', [1, 2, 3, 4]);
        $this->notifService->dispatch($notice, array_map('intval', $messageTo));

        // Re-query with the joined user name for the resource
        $notice = NoticeBoardModel::select('notice_boards.*', 'users.name as created_by_name')
            ->join('users', 'users.id', '=', 'notice_boards.created_by')
            ->where('notice_boards.id', $notice->id)
            ->first();

        return $this->success(new NoticeResource($notice), 'Notice posted successfully.');
    }

    /**
     * GET /api/v1/notices/{id}
     */
    public function show(int $id): JsonResponse
    {
        $notice = NoticeBoardModel::select(
                'notice_boards.*',
                'users.name as created_by_name'
            )
            ->join('users', 'users.id', '=', 'notice_boards.created_by')
            ->where('notice_boards.id', $id)
            ->first();

        if (! $notice) {
            return $this->error('Notice not found.', 404);
        }

        return $this->success(new NoticeResource($notice));
    }
}
