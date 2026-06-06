<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChatContactResource;
use App\Http\Resources\ChatMessageResource;
use App\Models\ChatModel;
use App\Models\User;
use App\Services\FirebaseService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Chat API — 1-on-1 messaging for the Shikshara mobile app.
 *
 * All role-based permission logic is shared with the web ChatController
 * through the private `canChatWith()` / `filterContacts()` helpers below.
 *
 * Endpoints:
 *   GET  /api/v1/chat/contacts              — contact list with last message + unread count
 *   GET  /api/v1/chat/contacts/search       — search users I'm allowed to message
 *   GET  /api/v1/chat/{userId}/messages     — conversation history (newest last, paginated)
 *   POST /api/v1/chat/{userId}/messages     — send a message (text or file)
 *   GET  /api/v1/chat/{userId}/messages/new — poll for new messages after a given ID
 *   POST /api/v1/chat/{userId}/mark-read    — mark conversation as read
 *   DELETE /api/v1/chat/messages/{id}       — soft-delete own message
 *   GET  /api/v1/chat/unread-count          — total unread badge count
 */
class ChatApiController extends Controller
{
    use ApiResponse;

    private const DAILY_LIMITS = [
        3 => 10,    // student
        4 => 20,    // parent
        2 => 50,    // teacher / staff
        5 => 50,    // accountant
        6 => 50,    // librarian
        1 => null,  // admin — unlimited
    ];

    public function __construct(
        private readonly FirebaseService $firebase,
    ) {}

    // ── 1. Contact list ───────────────────────────────────────────────────────

    /**
     * GET /api/v1/chat/contacts
     * Returns the conversation list: one entry per partner, newest first.
     * Each entry includes the last message preview + unread count.
     */
    public function contacts(Request $request): JsonResponse
    {
        $me = Auth::id();

        // Get one row per conversation partner (the latest message in each)
        $latestIds = DB::table('chat')
            ->selectRaw('MAX(id) as id')
            ->where('status', '!=', 2)
            ->where(fn ($q) => $q->where('sender_id', $me)->orWhere('receiver_id', $me))
            ->groupByRaw('IF(sender_id = ?, receiver_id, sender_id)', [$me])
            ->pluck('id');

        $rows = ChatModel::with(['sender', 'receiver'])
            ->whereIn('id', $latestIds)
            ->orderByDesc('id')
            ->get();

        // Attach unread count per partner
        $unreadMap = DB::table('chat')
            ->where('receiver_id', $me)
            ->where('status', 0)
            ->groupBy('sender_id')
            ->selectRaw('sender_id, COUNT(*) as cnt')
            ->pluck('cnt', 'sender_id');

        $contacts = $this->filterContacts($rows, $me)->map(function (ChatModel $chat) use ($me, $unreadMap) {
            $partnerId = (int) $chat->sender_id === $me ? $chat->receiver_id : $chat->sender_id;
            $chat->unread_count = $unreadMap[$partnerId] ?? 0;
            return $chat;
        });

        return $this->success(ChatContactResource::collection($contacts));
    }

    // ── 2. Search new contacts ────────────────────────────────────────────────

    /**
     * GET /api/v1/chat/contacts/search?q=teacher+name
     * Find users I'm allowed to start a conversation with.
     */
    public function search(Request $request): JsonResponse
    {
        $q    = $request->input('q', '');
        $me   = Auth::id();
        $type = (int) Auth::user()->user_type;

        $query = User::where('id', '!=', $me)
            ->where('is_delete', 0)
            ->when($q, fn ($s) => $s->where(fn ($w) =>
                $w->where('name', 'like', "%$q%")
                  ->orWhere('last_name', 'like', "%$q%")
                  ->orWhere('email', 'like', "%$q%")
            ));

        match ($type) {
            3 => $this->applyStudentFilter($query),
            2 => $this->applyTeacherFilter($query, $me),
            4 => $this->applyParentFilter($query, $me),
            1 => null,  // admin sees everyone
            default => $query->where('user_type', 1),
        };

        $users = $query->limit(20)->get();

        $result = $users->map(fn (User $u) => [
            'id'     => $u->id,
            'name'   => trim($u->name . ' ' . $u->last_name),
            'avatar' => $u->profileUrl(),
            'role'   => $this->roleName((int) $u->user_type),
            'email'  => $u->email,
        ]);

        return $this->success($result);
    }

    // ── 3. Conversation history ───────────────────────────────────────────────

    /**
     * GET /api/v1/chat/{userId}/messages?per_page=50
     * Returns the full conversation with $userId, oldest→newest.
     * Automatically marks all incoming messages as read.
     */
    public function messages(Request $request, int $userId): JsonResponse
    {
        $me = Auth::id();

        if (! $this->canChatWith($userId)) {
            return $this->error('You do not have permission to view this conversation.', 403);
        }

        // Mark incoming as read
        ChatModel::where('sender_id', $userId)
            ->where('receiver_id', $me)
            ->where('status', 0)
            ->update(['status' => 1]);

        $perPage  = min((int) $request->input('per_page', 50), 100);
        $messages = ChatModel::with('sender')
            ->where('status', '!=', 2)
            ->where(fn ($q) =>
                $q->where(fn ($x) => $x->where('sender_id', $me)->where('receiver_id', $userId))
                  ->orWhere(fn ($x) => $x->where('sender_id', $userId)->where('receiver_id', $me))
            )
            ->orderBy('id')
            ->paginate($perPage);

        // Include partner info so Flutter doesn't need a second call
        $partner = User::find($userId);

        return $this->success([
            'partner'  => $partner ? [
                'id'     => $partner->id,
                'name'   => trim($partner->name . ' ' . $partner->last_name),
                'avatar' => $partner->profileUrl(),
                'role'   => $this->roleName((int) $partner->user_type),
            ] : null,
            'messages' => ChatMessageResource::collection($messages),
            'meta'     => [
                'current_page' => $messages->currentPage(),
                'last_page'    => $messages->lastPage(),
                'total'        => $messages->total(),
                'last_id'      => $messages->last()?->id ?? 0,
            ],
        ]);
    }

    // ── 4. Send message ───────────────────────────────────────────────────────

    /**
     * POST /api/v1/chat/{userId}/messages
     * Body: { message?: string, file?: UploadedFile }
     * Returns the saved message + updated quota info.
     */
    public function send(Request $request, int $userId): JsonResponse
    {
        if (! $this->canChatWith($userId)) {
            return $this->error('You do not have permission to message this user.', 403);
        }

        $request->validate([
            'message'  => ['nullable', 'string', 'max:5000'],
            'file'     => ['nullable', 'file', 'max:20480'],
        ]);

        if (! $request->filled('message') && ! $request->hasFile('file')) {
            return $this->error('Message or file is required.', 422);
        }

        // Daily quota
        $usage = $this->messageUsage();
        if (! $usage['unlimited'] && $usage['remaining'] <= 0) {
            return $this->error('Daily message limit reached. You can send again tomorrow.', 429, $usage);
        }

        $data = [
            'tenant_id'   => tenant('id'),
            'sender_id'   => Auth::id(),
            'receiver_id' => $userId,
            'message'     => $request->input('message', ''),
            'status'      => 0,
        ];

        if ($request->hasFile('file')) {
            $file      = $request->file('file');
            $ext       = strtolower($file->getClientOriginalExtension());
            $fileName  = Str::random(24) . '.' . $ext;
            $file->move(storage_path('app/public/chat/'), $fileName);

            $data['file']               = $fileName;
            $data['file_original_name'] = $file->getClientOriginalName();
            $data['file_type']          = match (true) {
                in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) => 'image',
                $ext === 'pdf'                                          => 'pdf',
                in_array($ext, ['doc', 'docx'])                        => 'doc',
                default                                                 => 'other',
            };
        }

        $chat = ChatModel::create($data);
        $chat->load('sender');

        // ── FCM push to receiver ──────────────────────────────────────────────
        $this->pushChatMessage($chat, $userId);

        return $this->success([
            'message' => new ChatMessageResource($chat),
            'quota'   => $this->messageUsage(),
        ]);
    }

    // ── 5. Poll for new messages ──────────────────────────────────────────────

    /**
     * GET /api/v1/chat/{userId}/messages/new?after_id=123
     * Returns only messages created after the given ID.
     * Flutter polls this every 3 seconds while a chat screen is open.
     */
    public function newMessages(Request $request, int $userId): JsonResponse
    {
        $me      = Auth::id();
        $afterId = (int) $request->input('after_id', 0);

        if (! $this->canChatWith($userId)) {
            return $this->error('Not allowed.', 403);
        }

        // Mark incoming as read
        ChatModel::where('sender_id', $userId)
            ->where('receiver_id', $me)
            ->where('status', 0)
            ->update(['status' => 1]);

        $messages = ChatModel::with('sender')
            ->where('status', '!=', 2)
            ->where('id', '>', $afterId)
            ->where(fn ($q) =>
                $q->where(fn ($x) => $x->where('sender_id', $me)->where('receiver_id', $userId))
                  ->orWhere(fn ($x) => $x->where('sender_id', $userId)->where('receiver_id', $me))
            )
            ->orderBy('id')
            ->get();

        return $this->success([
            'has_new'  => $messages->isNotEmpty(),
            'last_id'  => $messages->last()?->id ?? $afterId,
            'messages' => ChatMessageResource::collection($messages),
        ]);
    }

    // ── 6. Mark conversation as read ─────────────────────────────────────────

    /**
     * POST /api/v1/chat/{userId}/mark-read
     * Marks all messages from $userId as read.
     */
    public function markRead(Request $request, int $userId): JsonResponse
    {
        $me = Auth::id();

        ChatModel::where('sender_id', $userId)
            ->where('receiver_id', $me)
            ->where('status', 0)
            ->update(['status' => 1]);

        return $this->success(['marked' => true]);
    }

    // ── 7. Delete own message ─────────────────────────────────────────────────

    /**
     * DELETE /api/v1/chat/messages/{id}
     * Soft-deletes a message (sets status=2, clears text).
     */
    public function deleteMessage(Request $request, int $id): JsonResponse
    {
        $chat = ChatModel::findOrFail($id);

        if ((int) $chat->sender_id !== (int) Auth::id()) {
            return $this->error('You can only delete your own messages.', 403);
        }

        $chat->update(['status' => 2, 'message' => '']);

        return $this->success(['deleted' => true]);
    }

    // ── 8. Total unread count ─────────────────────────────────────────────────

    /**
     * GET /api/v1/chat/unread-count
     * Returns the total unread message count for the badge on the nav bar.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = ChatModel::totalUnread((int) Auth::id());

        return $this->success(['unread' => $count]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Dispatch a FCM push notification to the message receiver.
     * Silently swallows errors — a failed push must never break message delivery.
     */
    private function pushChatMessage(ChatModel $chat, int $receiverId): void
    {
        try {
            $receiver = User::find($receiverId);
            if (! $receiver?->fcm_token) {
                return;
            }

            $sender  = $chat->sender;
            $title   = $sender ? trim($sender->name . ' ' . $sender->last_name) : 'New Message';
            $body    = $chat->message ?: match ($chat->file_type) {
                'image' => '📷 Sent a photo',
                'pdf'   => '📄 Sent a PDF',
                default => '📎 Sent a file',
            };

            $this->firebase->send(
                token: $receiver->fcm_token,
                title: $title,
                body:  $body,
                data:  [
                    'type'        => 'chat_message',
                    'sender_id'   => (string) $chat->sender_id,
                    'chat_id'     => (string) $chat->id,
                    'deep_link'   => 'shikshara://chat/' . $chat->sender_id,
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('[ChatApi] FCM push failed', ['error' => $e->getMessage()]);
        }
    }

    private function canChatWith(int $receiverId): bool
    {
        $user = Auth::user();
        if (! $user || $receiverId <= 0 || $receiverId === (int) $user->id) {
            return false;
        }

        $receiver = User::whereKey($receiverId)->where('is_delete', 0)->first();
        if (! $receiver) {
            return false;
        }

        if ((int) $user->user_type === 1) {
            return true;
        }

        if ((int) $receiver->user_type === 1) {
            return true;
        }

        return match ((int) $user->user_type) {
            2 => (int) $receiver->user_type === 3
                 && $user->teacherScope()->canAccessStudent((int) $receiver->id),
            3 => (int) $receiver->user_type === 2
                 && $this->teacherAssignedToStudent($receiver, $user),
            4 => (int) $receiver->user_type === 2
                 && $this->teacherAssignedToParentStudent($receiver, (int) $user->id),
            default => false,
        };
    }

    private function filterContacts($rows, int $me)
    {
        return $rows->filter(fn (ChatModel $chat) => $this->canChatWith(
            (int) ((int) $chat->sender_id === $me ? $chat->receiver_id : $chat->sender_id)
        ))->values();
    }

    private function teacherAssignedToStudent(User $teacher, User $student): bool
    {
        return DB::table('assign_class_teachers')
            ->where('teacher_id', $teacher->id)
            ->where('class_id', $student->class_id)
            ->where('section_id', $student->section_id)
            ->where('is_delete', 0)->where('status', 0)
            ->exists();
    }

    private function teacherAssignedToParentStudent(User $teacher, int $parentId): bool
    {
        return DB::table('assign_class_teachers')
            ->join('users as stu', fn ($j) =>
                $j->on('stu.class_id', '=', 'assign_class_teachers.class_id')
                  ->on('stu.section_id', '=', 'assign_class_teachers.section_id')
            )
            ->join('student_parent', 'student_parent.student_id', '=', 'stu.id')
            ->where('assign_class_teachers.teacher_id', $teacher->id)
            ->where('student_parent.parent_id', $parentId)
            ->where('assign_class_teachers.is_delete', 0)
            ->where('stu.is_delete', 0)
            ->exists();
    }

    private function applyStudentFilter($query): void
    {
        $user = Auth::user();
        $query->where(fn ($q) =>
            $q->where('user_type', 1)
              ->orWhere(fn ($s) =>
                  $s->where('user_type', 2)
                    ->whereExists(fn ($e) =>
                        $e->select(DB::raw(1))->from('assign_class_teachers')
                          ->whereColumn('assign_class_teachers.teacher_id', 'users.id')
                          ->where('class_id', $user->class_id)
                          ->where('section_id', $user->section_id)
                          ->where('is_delete', 0)->where('status', 0)
                    )
              )
        );
    }

    private function applyTeacherFilter($query, int $me): void
    {
        $query->where(fn ($q) =>
            $q->where('user_type', 1)
              ->orWhere(fn ($s) =>
                  $s->where('user_type', 3)
                    ->whereExists(fn ($e) =>
                        $e->select(DB::raw(1))->from('assign_class_teachers')
                          ->whereColumn('assign_class_teachers.class_id', 'users.class_id')
                          ->whereColumn('assign_class_teachers.section_id', 'users.section_id')
                          ->where('teacher_id', $me)->where('is_delete', 0)->where('status', 0)
                    )
              )
        );
    }

    private function applyParentFilter($query, int $me): void
    {
        $query->where(fn ($q) =>
            $q->where('user_type', 1)
              ->orWhere(fn ($s) =>
                  $s->where('user_type', 2)
                    ->whereExists(fn ($e) =>
                        $e->select(DB::raw(1))->from('assign_class_teachers')
                          ->join('users as stu', fn ($j) =>
                              $j->on('stu.class_id', '=', 'assign_class_teachers.class_id')
                                ->on('stu.section_id', '=', 'assign_class_teachers.section_id')
                          )
                          ->join('student_parent', 'student_parent.student_id', '=', 'stu.id')
                          ->whereColumn('assign_class_teachers.teacher_id', 'users.id')
                          ->where('student_parent.parent_id', $me)
                          ->where('assign_class_teachers.is_delete', 0)
                    )
              )
        );
    }

    private function messageUsage(): array
    {
        $user  = Auth::user();
        $type  = (int) $user->user_type;
        $limit = self::DAILY_LIMITS[$type] ?? 25;

        $sent = ChatModel::where('sender_id', $user->id)
            ->whereDate('created_at', today())
            ->count();

        return [
            'limit'     => $limit,
            'sent'      => $sent,
            'remaining' => is_null($limit) ? null : max(0, $limit - $sent),
            'unlimited' => is_null($limit),
            'label'     => is_null($limit)
                ? 'Unlimited messages today'
                : max(0, $limit - $sent) . ' of ' . $limit . ' messages left today',
        ];
    }

    private function roleName(int $type): string
    {
        return match ($type) {
            1 => 'Admin', 2 => 'Teacher', 3 => 'Student',
            4 => 'Parent', 5 => 'Accountant', 6 => 'Librarian',
            default => 'User',
        };
    }
}
