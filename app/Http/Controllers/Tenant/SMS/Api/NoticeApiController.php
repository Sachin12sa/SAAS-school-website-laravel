<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NoticeResource;
use App\Models\NoticeBoardModel;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoticeApiController extends Controller
{
    use ApiResponse;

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
