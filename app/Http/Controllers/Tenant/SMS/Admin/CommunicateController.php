<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SendEmailUserMail;
use App\Models\HigherEd\Program as HEProgram;
use App\Models\NoticeBoardMessageModel;
use App\Models\NoticeBoardModel;
use App\Models\User;
use App\Services\Sms\SmsGateway;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class CommunicateController extends Controller
{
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
        $save = new NoticeBoardModel;
        $save->title        = $request->title;
        $save->notice_date  = $request->notice_date;
        $save->publish_date = $request->publish_date;
        $save->message      = $request->message;
        $save->created_by   = Auth::user()->id;

        // HE program targeting (optional)
        $targetPrograms = $request->input('target_programs', []);
        $save->target_programs = ! empty($targetPrograms) ? json_encode(array_map('intval', $targetPrograms)) : null;

        $save->save();

        if (! empty($request->message_to)) {
            foreach ($request->message_to as $message_to) {
                $message = new NoticeBoardMessageModel;
                $message->notice_board_id = $save->id;
                $message->message_to = $message_to;
                $message->save();
            }
        }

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

            if (!$save) {
                abort(404);
            }

            $save->title          = trim($request->title);
            $save->notice_date    = trim($request->notice_date);
            $save->publish_date   = trim($request->publish_date);
            $save->message        = trim($request->message);
            $targetPrograms       = $request->input('target_programs', []);
            $save->target_programs = ! empty($targetPrograms) ? json_encode(array_map('intval', $targetPrograms)) : null;
            $save->save();

            // 🔥 Delete old message_to first
            NoticeBoardMessageModel::where('notice_board_id', $save->id)->delete();

            if (!empty($request->message_to)) {
                foreach ($request->message_to as $message_to) {
                    NoticeBoardMessageModel::create([
                        'notice_board_id' => $save->id,
                        'message_to' => $message_to
                    ]);
                }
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
    public function myNoticeBoardStudent()
    {
        $student_id = Auth::user()->user_type;
        $data['header_title'] = 'My Notice Board';
        $data['getRecord'] = NoticeBoardModel::getRecordUser($student_id);
        return view('tenant.sms.student.my_notice_board', $data);
    }
    // teacher side
    public function myNoticeBoardTeacher()
    {
        $teacher_id = Auth::user()->user_type;
        $data['header_title'] = 'My Notice Board';
        $data['getRecord'] = NoticeBoardModel::getRecordUser($teacher_id);
        return view('tenant.sms.teacher.my_notice_board', $data);
    }

    // parent side 
    public function myNoticeBoardParent()
    {
        $parent_id = Auth::user()->user_type;
        $data['header_title'] = 'My Notice Board';
        $data['getRecord'] = NoticeBoardModel::getRecordUser($parent_id);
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

    public function bulkSms(Request $request, SmsGateway $smsGateway)
    {
        abort_unless(auth()->user()?->canAccess('send_sms'), 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer'],
        ]);

        $recipients = $this->recipients($validated['user_ids'], [], 'mobile_number');
        $sent = 0;

        foreach ($recipients as $recipient) {
            $smsGateway->send($recipient->mobile_number, $validated['message']);
            $sent++;
        }

        return back()->with('success', "SMS sent to {$sent} selected recipient(s).");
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
            Mail::to($recipient->email)->send(new SendEmailUserMail($recipient, $subject, $message));
            $sent++;
        }

        return $sent;
    }
}
