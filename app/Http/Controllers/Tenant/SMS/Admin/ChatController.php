<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatModel;
use App\Models\User;
use App\Services\FirebaseService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    private const BASE = 'admin/chat';

    public function __construct(private readonly FirebaseService $firebase) {}

    // ── Main view ─────────────────────────────────────────────────────────────

    public function chat(Request $request)
    {
        $me  = Auth::id();
        $rid = (int) $request->receiver_id;

        $receiver = $rid ? User::find($rid) : null;

        if ($receiver && $rid) {
            abort_unless($this->canChatWith($rid), 403, 'You cannot open this conversation.');

            // Mark incoming as read
            ChatModel::where('sender_id', $rid)->where('receiver_id', $me)->where('status', 0)
                     ->update(['status' => 1]);
        }

        $conversation = $rid ? ChatModel::getConversation($me, $rid) : collect();
        $contacts     = $this->filterAllowedContacts(ChatModel::getContactList($me));

        return view('tenant.sms.chat.index', [
            'header_title' => 'Messages',
            'receiver_id'  => $rid,
            'getReceiver'  => $receiver,
            'getChat'      => $conversation,
            'getChatUsers' => $contacts,
            'messageUsage' => $this->messageUsage(Auth::user()),
        ]);
    }

    // ── Send message (AJAX) ───────────────────────────────────────────────────

    public function submitChat(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'message'     => 'nullable|string|max:5000',
            'file_name'   => 'nullable|file|max:20480',
        ]);

        if (!$request->filled('message') && !$request->hasFile('file_name')) {
            return response()->json(['status' => false, 'message' => 'Message or file required.'], 422);
        }

        if (! $this->canChatWith((int) $request->receiver_id)) {
            return response()->json(['status' => false, 'message' => 'You cannot message this user.'], 403);
        }

        $usage = $this->messageUsage(Auth::user());
        if (!$usage['unlimited'] && $usage['remaining'] <= 0) {
            return response()->json([
                'status' => false,
                'message' => 'Daily message limit reached. You can send again tomorrow.',
                'quota' => $usage,
            ], 429);
        }

        $data = [
            'tenant_id'   => tenant('id'),
            'sender_id'   => Auth::id(),
            'receiver_id' => $request->receiver_id,
            'message'     => $request->input('message', ''),
            'status'      => 0,
        ];

        if ($request->hasFile('file_name')) {
            $file      = $request->file('file_name');
            $ext       = strtolower($file->getClientOriginalExtension());
            $fileName  = Str::random(24) . '.' . $ext;
            $file->move(storage_path('app/public/chat/'), $fileName);

            $data['file']               = $fileName;
            $data['file_original_name'] = $file->getClientOriginalName();
            $data['file_type']          = in_array($ext, ['jpg','jpeg','png','gif','webp'])
                                            ? 'image'
                                            : (in_array($ext, ['pdf']) ? 'pdf'
                                            : (in_array($ext, ['doc','docx']) ? 'doc' : 'other'));
        }

        $chat = ChatModel::create($data);
        $chat->load('sender');
        $usage = $this->messageUsage(Auth::user());

        // Push notification to the receiver's mobile device (silently swallow errors)
        $this->pushChatMessage($chat);

        return response()->json([
            'status'  => true,
            'id'      => $chat->id,
            'quota'   => $usage,
            'success' => view('tenant.sms.chat._single', ['value' => $chat])->render(),
        ]);
    }

    // ── Poll new messages (AJAX, incremental via after_id) ───────────────────

    public function getNewMessages(Request $request)
    {
        $me  = Auth::id();
        $rid = (int) $request->receiver_id;
        $afterId = (int) ($request->after_id ?? 0);

        if (! $this->canChatWith($rid)) {
            return response()->json(['status' => false, 'message' => 'You cannot open this conversation.'], 403);
        }

        // Mark incoming as read
        ChatModel::where('sender_id', $rid)->where('receiver_id', $me)->where('status', 0)
                 ->update(['status' => 1]);

        $messages = ChatModel::getConversation($me, $rid, $afterId ?: null);
        $lastId   = $messages->last()?->id ?? $afterId;

        return response()->json([
            'status'   => true,
            'last_id'  => $lastId,
            'has_new'  => $messages->isNotEmpty(),
            'success'  => view('tenant.sms.chat._messages', ['getChat' => $messages])->render(),
        ]);
    }

    // ── Full reload (initial + after reconnect) ───────────────────────────────

    public function getChatMessages(Request $request)
    {
        $me  = Auth::id();
        $rid = (int) $request->receiver_id;

        if (! $this->canChatWith($rid)) {
            return response()->json(['status' => false, 'message' => 'You cannot open this conversation.'], 403);
        }

        ChatModel::where('sender_id', $rid)->where('receiver_id', $me)->where('status', 0)
                 ->update(['status' => 1]);

        $messages = ChatModel::getConversation($me, $rid);

        return response()->json([
            'status'  => true,
            'last_id' => $messages->last()?->id ?? 0,
            'success' => view('tenant.sms.chat._messages', ['getChat' => $messages])->render(),
        ]);
    }

    // ── Delete own message ────────────────────────────────────────────────────

    public function deleteMessage(Request $request)
    {
        $msg = ChatModel::findOrFail($request->id);

        if ($msg->sender_id !== Auth::id()) {
            return response()->json(['status' => false, 'message' => 'Not allowed.'], 403);
        }

        $msg->update(['status' => 2, 'message' => '']);   // soft delete

        return response()->json(['status' => true]);
    }

    // ── FCM push for new chat message ─────────────────────────────────────────

    private function pushChatMessage(ChatModel $chat): void
    {
        try {
            $receiver = User::find($chat->receiver_id);
            if (! $receiver || ! $receiver->fcm_token) {
                return;
            }

            $sender      = $chat->sender;
            $senderName  = $sender ? trim($sender->name . ' ' . $sender->last_name) : 'New message';
            $preview     = $chat->message
                ? Str::limit($chat->message, 80)
                : ($chat->file_type === 'image' ? '📷 Photo' : ($chat->file_type === 'pdf' ? '📄 PDF' : '📎 File'));

            $this->firebase->send(
                token: $receiver->fcm_token,
                title: $senderName,
                body:  $preview,
                data:  [
                    'type'       => 'chat',
                    'sender_id'  => (string) $chat->sender_id,
                    'deep_link'  => 'shikshara://chat/' . $chat->sender_id,
                ],
            );
        } catch (\Throwable $e) {
            Log::debug('[Chat] FCM push failed (non-fatal)', ['error' => $e->getMessage()]);
        }
    }

    // ── Sidebar contact search ────────────────────────────────────────────────

    public function getChatSearchUser(Request $request)
    {
        $contacts = $this->filterAllowedContacts(ChatModel::getContactList(Auth::id(), $request->search ?? ''));

        return response()->json([
            'status'  => true,
            'success' => view('tenant.sms.chat._user_list', [
                'getChatUsers' => $contacts,
                'receiver_id'  => $request->receiver_id,
            ])->render(),
        ]);
    }

    // ── New conversation user search ──────────────────────────────────────────

    public function searchAllUsers(Request $request)
    {
        $search = $request->input('search', '');
        $me     = Auth::id();
        $type   = Auth::user()->user_type;

        $query = User::where('id', '!=', $me)
            ->where('is_delete', 0)
            ->where(function ($q) use ($search) {
                $q->where('name',     'like', "%$search%")
                  ->orWhere('last_name', 'like', "%$search%")
                  ->orWhere('email',     'like', "%$search%");
            });

        // Role-based contact permissions
        match ($type) {
            3 => $this->applyStudentFilter($query),   // student
            2 => $this->applyTeacherFilter($query, $me),  // teacher
            4 => $this->applyParentFilter($query, $me),   // parent
            1 => null,                                     // admin = all
            default => $query->where('user_type', 1),       // other staff can only start admin conversations
        };

        $users = $query->limit(15)->get();

        $html = $users->map(fn (User $u) => $this->userResultHtml($u))->implode('');

        if (!$users->count()) {
            $html = '<p class="text-muted text-center small py-3">No users found.</p>';
        }

        return response()->json(['status' => true, 'success' => $html]);
    }

    // ── Global unread count + dropdown HTML ───────────────────────────────────

    public function globalUnread(Request $request)
    {
        $me = Auth::id();

        $groups = ChatModel::with('sender')
            ->where('receiver_id', $me)->where('status', 0)
            ->orderByDesc('created_at')->get()->groupBy('sender_id');

        $count = ChatModel::where('receiver_id', $me)->where('status', 0)->count();

        if ($groups->isEmpty()) {
            return response()->json(['count' => 0, 'html' => $this->emptyMsgHtml()]);
        }

        $html = '';
        foreach ($groups->take(5) as $sid => $msgs) {
            $sender  = $msgs->first()->sender;
            $latest  = $msgs->first();
            $n       = $msgs->count();
            $preview = Str::limit($latest->message ?: 'Sent an attachment', 40);
            $ago     = Carbon::parse($latest->created_at)->diffForHumans(null, true);
            $role    = $this->roleName($sender->user_type);

            $html .= '<a href="' . url('admin/chat?receiver_id=' . $sid) . '"
                style="display:flex;align-items:center;gap:12px;padding:10px 16px;
                       border-bottom:1px solid rgba(0,0,0,.04);text-decoration:none;color:inherit;
                       transition:background .12s;"
                onmouseover="this.style.background=\'rgba(0,0,0,.03)\'"
                onmouseout="this.style.background=\'\'">
                <div style="position:relative;flex-shrink:0;">
                    <img src="' . $sender->getProfile() . '" style="width:38px;height:38px;border-radius:50%;object-fit:cover;border:2px solid #e2e8f0;">
                    ' . ($n > 1 ? '<span style="position:absolute;top:-3px;right:-3px;background:#ef4444;color:#fff;font-size:.6rem;font-weight:700;min-width:16px;height:16px;border-radius:8px;display:flex;align-items:center;justify-content:center;border:2px solid #fff;padding:0 3px;">' . $n . '</span>' : '') . '
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:.82rem;font-weight:600;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        ' . e($sender->name . ' ' . $sender->last_name) . ' <span class="badge bg-secondary ms-1" style="font-size:.6rem;font-weight:normal;">' . $role . '</span>
                    </div>
                    <div style="font-size:.74rem;color:#6b7280;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' . e($preview) . '</div>
                </div>
                <div style="font-size:.68rem;color:#9ca3af;flex-shrink:0;">' . $ago . '</div>
            </a>';
        }

        if ($groups->count() > 5) {
            $more = $groups->count() - 5;
            $html .= '<div style="text-align:center;padding:8px;font-size:.74rem;color:#6b7280;">+ ' . $more . ' more conversation' . ($more > 1 ? 's' : '') . '</div>';
        }

        return response()->json(['count' => $count, 'html' => $html]);
    }

    // ── Notifications ─────────────────────────────────────────────────────────

    public function globalNotifications(Request $request)
    {
        try {
            $notes = Auth::user()->unreadNotifications()->orderByDesc('created_at')->take(6)->get();
            $count = Auth::user()->unreadNotifications()->count();
        } catch (\Exception) {
            return response()->json(['count' => 0, 'html' => self::emptyNotifHtml()]);
        }

        if ($notes->isEmpty()) {
            return response()->json(['count' => 0, 'html' => self::emptyNotifHtml()]);
        }

        $html = '';
        foreach ($notes as $n) {
            $d    = $n->data;
            $icon = $d['icon'] ?? 'bi-bell-fill';
            $bg   = $d['bg']   ?? 'rgba(59,130,246,.12)';
            $col  = $d['color'] ?? '#3b82f6';
            $ago  = Carbon::parse($n->created_at)->diffForHumans(null, true);

            $html .= '<a href="' . e($d['url'] ?? '#') . '"
                style="display:flex;align-items:flex-start;gap:12px;padding:10px 16px;
                       border-bottom:1px solid rgba(0,0,0,.04);text-decoration:none;color:inherit;
                       background:rgba(59,130,246,.025);transition:background .12s;"
                onmouseover="this.style.background=\'rgba(0,0,0,.03)\'"
                onmouseout="this.style.background=\'rgba(59,130,246,.025)\'">
                <div style="width:36px;height:36px;border-radius:10px;background:' . e($bg) . ';color:' . e($col) . ';display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.9rem;"><i class="bi ' . e($icon) . '"></i></div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:.8rem;font-weight:600;color:#111827;">' . e($d['title'] ?? 'Notification') . '</div>
                    ' . (!empty($d['body']) ? '<div style="font-size:.73rem;color:#6b7280;margin-top:2px;">' . e(Str::limit($d['body'], 55)) . '</div>' : '') . '
                    <div style="font-size:.68rem;color:#9ca3af;margin-top:3px;"><i class="bi bi-clock me-1"></i>' . $ago . '</div>
                </div>
                <div style="width:7px;height:7px;border-radius:50%;background:#3b82f6;flex-shrink:0;margin-top:5px;"></div>
            </a>';
        }

        return response()->json(['count' => $count, 'html' => $html]);
    }

    public function markNotificationsRead(Request $request)
    {
        try { Auth::user()->unreadNotifications->markAsRead(); } catch (\Exception) {}
        return response()->json(['status' => true]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function applyStudentFilter($query): void
    {
        $user = Auth::user();
        $cid  = $user->class_id;
        $sid  = $user->section_id;

        $query->where(function ($q) use ($cid, $sid) {
            $q->where('user_type', 1)
              ->orWhere(function ($s) use ($cid, $sid) {
                  $s->where('user_type', 2)
                    ->whereExists(fn ($e) =>
                        $e->select(DB::raw(1))->from('assign_class_teachers')
                          ->whereColumn('assign_class_teachers.teacher_id', 'users.id')
                          ->where('class_id', $cid)->where('section_id', $sid)
                          ->where('is_delete', 0)->where('status', 0)
                    );
              });
        });
    }

    private function filterAllowedContacts($contacts)
    {
        return $contacts
            ->filter(function (ChatModel $chat) {
                $partnerId = (int) ($chat->sender_id === Auth::id() ? $chat->receiver_id : $chat->sender_id);
                return $this->canChatWith($partnerId);
            })
            ->values();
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

    private function teacherAssignedToStudent(User $teacher, User $student): bool
    {
        return DB::table('assign_class_teachers')
            ->where('teacher_id', $teacher->id)
            ->where('class_id', $student->class_id)
            ->where('section_id', $student->section_id)
            ->where('is_delete', 0)
            ->where('status', 0)
            ->exists();
    }

    private function teacherAssignedToParentStudent(User $teacher, int $parentId): bool
    {
        return DB::table('assign_class_teachers')
            ->join('users as stu', function ($join) {
                $join->on('stu.class_id', '=', 'assign_class_teachers.class_id')
                    ->on('stu.section_id', '=', 'assign_class_teachers.section_id');
            })
            ->join('student_parent', 'student_parent.student_id', '=', 'stu.id')
            ->where('assign_class_teachers.teacher_id', $teacher->id)
            ->where('student_parent.parent_id', $parentId)
            ->where('assign_class_teachers.is_delete', 0)
            ->where('assign_class_teachers.status', 0)
            ->where('stu.is_delete', 0)
            ->exists();
    }

    private function applyTeacherFilter($query, int $me): void
    {
        $query->where(function ($q) use ($me) {
            $q->where('user_type', 1)
              ->orWhere(function ($s) use ($me) {
                  $s->where('user_type', 3)
                    ->whereExists(fn ($e) =>
                        $e->select(DB::raw(1))->from('assign_class_teachers')
                          ->whereColumn('assign_class_teachers.class_id', 'users.class_id')
                          ->whereColumn('assign_class_teachers.section_id', 'users.section_id')
                          ->where('teacher_id', $me)->where('is_delete', 0)->where('status', 0)
                    );
              });
        });
    }

    private function applyParentFilter($query, int $me): void
    {
        $query->where(function ($q) use ($me) {
            $q->where('user_type', 1)
              ->orWhere(function ($s) use ($me) {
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
                    );
              });
        });
    }

    private function userResultHtml(User $u): string
    {
        $role = $this->roleName($u->user_type);
        return '<a href="' . url('admin/chat?receiver_id=' . $u->id) . '"
            class="chat-user-result d-flex align-items-center p-2 rounded-3 text-decoration-none mb-1">
            <img src="' . $u->getProfile() . '" class="rounded-circle me-3 flex-shrink-0" style="width:42px;height:42px;object-fit:cover;">
            <div>
                <div class="chat-user-result-name fw-semibold" style="font-size:.88rem;">
                    ' . e($u->name . ' ' . $u->last_name) . '
                    <span class="badge bg-secondary ms-1" style="font-size:.6rem;font-weight:normal;">' . $role . '</span>
                </div>
                <div class="text-muted" style="font-size:.76rem;">' . e($u->email) . '</div>
            </div>
        </a>';
    }

    private function roleName(int $type): string
    {
        return match ($type) {
            1 => 'Admin', 2 => 'Teacher', 3 => 'Student',
            4 => 'Parent', 5 => 'Accountant', 6 => 'Librarian',
            default => 'User',
        };
    }

    private function messageUsage(User $user): array
    {
        $limit = $this->dailyMessageLimit((int) $user->user_type);
        $sent = ChatModel::where('sender_id', $user->id)
            ->whereDate('created_at', today())
            ->count();

        return [
            'limit' => $limit,
            'sent' => $sent,
            'remaining' => is_null($limit) ? null : max(0, $limit - $sent),
            'unlimited' => is_null($limit),
            'label' => is_null($limit) ? 'Unlimited messages today' : max(0, $limit - $sent) . ' of ' . $limit . ' messages left today',
        ];
    }

    private function dailyMessageLimit(int $type): ?int
    {
        return match ($type) {
            3 => 10,   // student
            4 => 20,   // parent
            2 => 50,   // staff / teacher
            5, 6 => 50,
            1 => null, // admin
            default => 25,
        };
    }

    private function emptyMsgHtml(): string
    {
        return '<div class="text-center py-4" style="color:#9ca3af;">
            <i class="bi bi-chat-square-text" style="font-size:2rem;opacity:.35;display:block;margin-bottom:8px;"></i>
            <div style="font-size:.78rem;">No unread messages</div>
        </div>';
    }

    private static function emptyNotifHtml(): string
    {
        return '<div class="text-center py-4" style="color:#9ca3af;">
            <i class="bi bi-bell-slash" style="font-size:2rem;opacity:.35;display:block;margin-bottom:8px;"></i>
            <div style="font-size:.78rem;">No new notifications</div>
        </div>';
    }
}
