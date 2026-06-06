<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendBulkSmsJob;
use App\Mail\SendEmailUserMail;
use App\Models\ClassModel;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\NoticeBoardMessageModel;
use App\Models\NoticeBoardModel;
use App\Models\SmsSendLog;
use App\Models\User;
use App\Services\NoticeBoardNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class CommunicateController extends Controller
{
    public function __construct(
        private readonly NoticeBoardNotificationService $notifService,
    ) {}

//
    public function noticeBoard()
    {

        $data['header_title'] = 'Notice Board';
        $data['getRecord'] = NoticeBoardModel::getRecord();
        return view('tenant.sms.admin.communicate.noticeboard.list', $data);
    }
    
    public function addNoticeBoard(){
        $heEnabled = tenant()->hasFeature('higher_education');
        $data['header_title'] = 'Add New Notice Board';
        $data['heEnabled']    = $heEnabled;
        $data['hePrograms']   = $heEnabled ? HEProgram::getActive() : collect();
        return view('tenant.sms.admin.communicate.noticeboard.add', $data);
    }

    public function insertNoticeBoard(Request $request){
        // Audit C2 FIX: add proper validation — was direct assignment with no rules
        $validated = $request->validate([
            'title'           => ['required', 'string', 'max:255'],
            'notice_date'     => ['required', 'date'],
            'publish_date'    => ['nullable', 'date'],
            'message'         => ['required', 'string', 'max:10000'],
            'message_to'      => ['nullable', 'array'],
            'message_to.*'    => ['integer', 'in:1,2,3,4,5,6'],
            'target_programs' => ['nullable', 'array'],
            'target_programs.*' => ['integer'],
        ]);

        $save = new NoticeBoardModel;
        $save->title        = $validated['title'];
        $save->notice_date  = $validated['notice_date'];
        $save->publish_date = $validated['publish_date'] ?? null;
        $save->message      = $validated['message'];
        $save->created_by   = Auth::id();

        $targetPrograms = $validated['target_programs'] ?? [];
        $save->target_programs = ! empty($targetPrograms) ? json_encode(array_map('intval', $targetPrograms)) : null;
        $save->save();

        $messageTo = [];
        if (! empty($validated['message_to'])) {
            foreach ($validated['message_to'] as $message_to) {
                $message = new NoticeBoardMessageModel;
                $message->notice_board_id = $save->id;
                $message->message_to = $message_to;
                $message->save();
                $messageTo[] = (int) $message_to;
            }
        }

        // Dispatch bell notification only on CREATE (not on every edit)
        $this->notifService->dispatch($save, $messageTo);

        return redirect('admin/communicate/notice_board')->with('success','Notice Board Successfully Created.');
    }
    public function editNoticeBoard($id){
        $data['getRecord'] = NoticeBoardModel::with('getMessage')->find($id);
        if (!empty($data['getRecord'])) {
            $heEnabled = tenant()->hasFeature('higher_education');
            $data['header_title'] = 'Edit Notice Board';
            $data['heEnabled']    = $heEnabled;
            $data['hePrograms']   = $heEnabled ? HEProgram::getActive() : collect();
            return view('tenant.sms.admin.communicate.noticeboard.edit', $data);
        } else {
            abort(404);
        }
        
        
    }
    public function updateNoticeBoard($id, Request $request)
    {
        $save = NoticeBoardModel::find($id);
        if (!$save) abort(404);

        // Audit C2 FIX: add proper validation on update too
        $validated = $request->validate([
            'title'           => ['required', 'string', 'max:255'],
            'notice_date'     => ['required', 'date'],
            'publish_date'    => ['nullable', 'date'],
            'message'         => ['required', 'string', 'max:10000'],
            'message_to'      => ['nullable', 'array'],
            'message_to.*'    => ['integer', 'in:1,2,3,4,5,6'],
            'target_programs' => ['nullable', 'array'],
            'target_programs.*' => ['integer'],
            // Audit C4 FIX: admin explicitly decides whether to re-notify
            'send_notification' => ['nullable', 'boolean'],
        ]);

        $targetPrograms = $validated['target_programs'] ?? [];
        $save->title          = $validated['title'];
        $save->notice_date    = $validated['notice_date'];
        $save->publish_date   = $validated['publish_date'] ?? null;
        $save->message        = $validated['message'];
        $save->target_programs = ! empty($targetPrograms) ? json_encode(array_map('intval', $targetPrograms)) : null;
        $save->save();

        NoticeBoardMessageModel::where('notice_board_id', $save->id)->delete();
        $updatedMessageTo = [];
        if (!empty($validated['message_to'])) {
            foreach ($validated['message_to'] as $message_to) {
                NoticeBoardMessageModel::create([
                    'notice_board_id' => $save->id,
                    'message_to'      => $message_to,
                ]);
                $updatedMessageTo[] = (int) $message_to;
            }
        }

        // Audit C4 FIX: only re-notify if admin explicitly checked "Notify again"
        if ($request->boolean('send_notification', false)) {
            $this->notifService->dispatch($save, $updatedMessageTo);
        }

        return redirect('admin/communicate/notice_board')
            ->with('success', 'Notice Board Successfully Updated.');
    }
    public function deleteNoticeBoard($id){
        $user = NoticeBoardModel::getSingle($id);
        $user->is_delete = 1;
        $user->save();
        return redirect('admin/communicate/notice_board')->with('success','Notice Board Successfully Deleted');
    } 

    // My Student side
    // Audit C1 FIX: was using Auth::user()->user_type (returns 2/3/4 role number)
    // instead of the actual user_type value for filtering notices.
    // getRecordUser() filters by message_to which stores user_type integers (2=teacher, 3=student, 4=parent)
    public function myNoticeBoardStudent()
    {
        $data['header_title'] = 'My Notice Board';
        // user_type = 3 for students — pass the role type, NOT the user ID
        $data['getRecord'] = NoticeBoardModel::getRecordUser(3);
        return view('tenant.sms.student.my_notice_board', $data);
    }

    // teacher side
    public function myNoticeBoardTeacher()
    {
        $data['header_title'] = 'My Notice Board';
        // user_type = 2 for teachers
        $data['getRecord'] = NoticeBoardModel::getRecordUser(2);
        return view('tenant.sms.teacher.my_notice_board', $data);
    }

    // parent side
    public function myNoticeBoardParent()
    {
        $data['header_title'] = 'My Notice Board';
        // user_type = 4 for parents
        $data['getRecord'] = NoticeBoardModel::getRecordUser(4);
        return view('tenant.sms.parent.my_notice_board', $data);
    }
    // Send Emails
    public function sendEmail()
    {

        $data['header_title'] = 'Send Mail';
        $data['getRecord'] = NoticeBoardModel::getRecord();
        return view('tenant.sms.admin.communicate.send_email', $data);
    }

    public function searchEmail(Request $request)
        {
            $json = [];

            if (!empty($request->search)) {

                $getUser = User::SearchUser($request->search);

                foreach ($getUser as $value) {
                    $type = '';
                    if($value->user_type == 1)
                        {
                            $type = 'Admin';
                        }
                    elseif($value->user_type == 2)
                        {
                            $type = 'Employee';
                        }
                    elseif($value->user_type == 3)
                        {
                            $type = 'Student';
                        } 
                    elseif($value->user_type == 4)
                        {
                            $type = 'Parent';
                        }        

                    $name = $value->name . ' ' . $value->last_name.'-'.$type;

                    $json[] = [
                        'id' => $value->id,
                        'text' => $name
                    ];
                }
            }

            return response()->json($json);
        }
    public function sendEmailUser(Request $request)
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'user_id' => ['required_without:message_to', 'array'],
            'user_id.*' => ['integer'],
            'message_to' => ['required_without:user_id', 'array'],
            'message_to.*' => ['integer', Rule::in([1, 2, 3, 4])],
        ]);

        $recipients = $this->recipients(
            $validated['user_id'] ?? [],
            $validated['message_to'] ?? [],
            'email'
        );
        $sent = $this->sendEmails($recipients, $validated['subject'], $validated['message']);

        return redirect()->back()->with('success', "Email sent to {$sent} recipient(s).");
    }

    public function bulkEmail(Request $request)
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer'],
        ]);

        $recipients = $this->recipients($validated['user_ids'], [], 'email');
        $sent = $this->sendEmails($recipients, $validated['subject'], $validated['message']);

        return back()->with('success', "Email sent to {$sent} selected recipient(s).");
    }

    /** GET — dedicated bulk SMS composer page */
    public function sendSmsPage()
    {
        abort_unless(auth()->user()?->canAccess('send_sms'), 403);

        return view('tenant.sms.admin.communicate.send_sms', [
            'header_title' => 'Send Bulk SMS',
            'classes'      => ClassModel::orderBy('name')->get(),
            'userTypes'    => [
                2 => 'Teachers',
                3 => 'Students',
                4 => 'Parents',
                5 => 'Accountants',
            ],
            'smsDriver'    => config('services.sms.driver', 'log'),
            'recentLogs'   => SmsSendLog::where('tenant_id', tenant('id'))
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    /** POST — dispatch bulk SMS job to the queue */
    public function bulkSms(Request $request)
    {
        abort_unless(auth()->user()?->canAccess('send_sms'), 403);

        $validated = $request->validate([
            'message'     => ['required', 'string', 'max:612'], // max 4 SMS units
            'target'      => ['required', 'in:all,class,user_type,selected'],
            'class_id'    => ['nullable', 'integer'],
            'user_type'   => ['nullable', 'integer'],
            'user_ids'    => ['nullable', 'array'],
            'user_ids.*'  => ['integer'],
        ]);

        // ── Build recipient query ─────────────────────────────────────────────
        $query = User::where('is_delete', 0)
            ->whereNotNull('mobile_number')
            ->where('mobile_number', '!=', '');

        match ($validated['target']) {
            'class' => $query->whereHas('studentRecord', fn ($q) =>
                $q->where('class_id', $validated['class_id'])
            ),
            'user_type' => $query->where('user_type', $validated['user_type']),
            'selected'  => $query->whereIn('id', $validated['user_ids'] ?? []),
            default     => null, // 'all' — no extra filter
        };

        $phones = $query->pluck('mobile_number')->filter()->unique()->values()->toArray();

        if (empty($phones)) {
            return back()->with('error', 'No recipients found with a phone number for your selection.');
        }

        // ── Build human-readable target label ────────────────────────────────
        $targetLabel = match ($validated['target']) {
            'all'       => 'Everyone',
            'user_type' => ['Teachers', 'Students', 'Parents', 'Accountants'][$validated['user_type'] - 2] ?? 'By Role',
            'class'     => 'Class: ' . (ClassModel::find($validated['class_id'])?->name ?? $validated['class_id']),
            'selected'  => count($validated['user_ids'] ?? []) . ' specific user(s)',
            default     => ucfirst($validated['target']),
        };

        SendBulkSmsJob::dispatch(
            $phones,
            $validated['message'],
            tenant('id'),
            Auth::id(),
        );

        // ── Log the send ──────────────────────────────────────────────────────
        SmsSendLog::create([
            'tenant_id'       => tenant('id'),
            'sent_by'         => Auth::id(),
            'message'         => $validated['message'],
            'target_type'     => $validated['target'],
            'target_label'    => $targetLabel,
            'recipient_count' => count($phones),
            'driver'          => config('services.sms.driver', 'log'),
            'status'          => 'queued',
        ]);

        return back()->with('success', 'SMS queued for ' . count($phones) . ' recipient(s). It will be delivered in the background.');
    }

    private function recipients(array $ids, array $types, string $requiredColumn)
    {
        return User::query()
            ->where('is_delete', 0)
            ->where(function ($query) use ($ids, $types) {
                if ($ids) {
                    $query->whereIn('id', array_unique($ids));
                }

                if ($types) {
                    $method = $ids ? 'orWhereIn' : 'whereIn';
                    $query->{$method}('user_type', array_unique($types));
                }
            })
            ->whereNotNull($requiredColumn)
            ->where($requiredColumn, '!=', '')
            ->get()
            ->unique('id')
            ->values();
    }

    private function sendEmails($recipients, string $subject, string $message): int
    {
        $sent = 0;

        foreach ($recipients as $recipient) {
            // Audit C3 FIX: use queue() instead of send() — non-blocking
            // Mail::send() blocks the request (~0.5s per email × 100 = 50s timeout)
            // Mail::queue() dispatches immediately and returns — handler runs in background worker
            Mail::to($recipient->email)->queue(new SendEmailUserMail($recipient, $subject, $message));
            $sent++;
        }

        return $sent;
    }
}
