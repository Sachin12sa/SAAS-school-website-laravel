<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ReceptionAdmissionEnquiry;
use App\Models\ReceptionCallLog;
use App\Models\ReceptionComplaint;
use App\Models\ReceptionPostalRecord;
use App\Models\ReceptionReference;
use App\Models\ReceptionVisitorLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReceptionController extends Controller
{
    public function dashboard()
    {
        return view('tenant.sms.admin.reception.dashboard', [
            'stats' => [
                'enquiries'          => ReceptionAdmissionEnquiry::count(),
                'today_visitors'     => ReceptionVisitorLog::whereDate('visit_date', today())->count(),
                // Audit R5: split follow-ups into overdue + today
                'follow_ups_today'   => ReceptionCallLog::whereDate('follow_up_date', today())->count(),
                'follow_ups_overdue' => ReceptionCallLog::whereDate('follow_up_date', '<', today())
                    ->whereNull('follow_up_done_at')->count(),
                'pending_complaints' => ReceptionComplaint::where('status', '!=', 'resolved')->count(),
                // Visitors still inside (no exit time recorded)
                'visitors_inside'    => ReceptionVisitorLog::whereDate('visit_date', today())
                    ->whereNull('exit_time')->count(),
            ],
            'recentEnquiries' => ReceptionAdmissionEnquiry::with(['assignedUser', 'applyingClass'])
                ->latest()->limit(5)->get(),
            'recentComplaints' => ReceptionComplaint::with(['type', 'assignedUser'])
                ->where('status', '!=', 'resolved')
                ->latest()->limit(5)->get(),
            // Today's follow-ups due
            'followUpsDue' => ReceptionCallLog::whereDate('follow_up_date', today())
                ->latest()->limit(10)->get(),
        ]);
    }

    public function enquiries(Request $request)
    {
        return view('tenant.sms.admin.reception.enquiries', [
            ...$this->sharedData(),
            'records' => ReceptionAdmissionEnquiry::with(['assignedUser', 'applyingClass', 'reference', 'responseType'])
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = '%'.$request->string('search')->toString().'%';
                    $query->where(fn ($q) => $q->where('name', 'like', $search)
                        ->orWhere('mobile_no', 'like', $search)
                        ->orWhere('father_name', 'like', $search));
                })
                ->latest()
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function storeEnquiry(Request $request): RedirectResponse
    {
        ReceptionAdmissionEnquiry::create($this->validateEnquiry($request) + [
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Admission enquiry saved.');
    }

    public function updateEnquiry(Request $request, ReceptionAdmissionEnquiry $enquiry): RedirectResponse
    {
        $enquiry->update($this->validateEnquiry($request));

        return back()->with('success', 'Admission enquiry updated.');
    }

    public function destroyEnquiry(ReceptionAdmissionEnquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return back()->with('success', 'Admission enquiry deleted.');
    }

    /**
     * Audit R3: Convert enquiry → pre-fill student admission form.
     * Sets status to 'converted' and redirects to admission create with pre-filled data.
     */
    public function convertEnquiry(ReceptionAdmissionEnquiry $enquiry): RedirectResponse
    {
        if ($enquiry->status === 'converted') {
            return back()->with('error', 'This enquiry has already been converted to admission.');
        }

        $enquiry->update(['status' => 'converted']);

        // Redirect to student create form with enquiry data pre-filled via query params
        return redirect()->route('admin.students.create', [
            'prefill_name'        => $enquiry->name,
            'prefill_father_name' => $enquiry->father_name,
            'prefill_mobile'      => $enquiry->mobile_no,
            'prefill_class_id'    => $enquiry->class_id,
            'from_enquiry'        => $enquiry->id,
        ])->with('success', "Enquiry converted. Student form pre-filled from enquiry data.");
    }

    public function postal(Request $request)
    {
        return view('tenant.sms.admin.reception.postal', [
            ...$this->sharedData(),
            'records' => ReceptionPostalRecord::query()
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = '%'.$request->string('search')->toString().'%';
                    $query->where(fn ($q) => $q->where('reference_no', 'like', $search)
                        ->orWhere('sender_title', 'like', $search)
                        ->orWhere('receiver_title', 'like', $search));
                })
                ->latest()
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function storePostal(Request $request): RedirectResponse
    {
        $data = $this->validatePostal($request);

        if ($request->hasFile('document_file')) {
            $data['document_path'] = $request->file('document_file')->store('reception/postal', 'public');
        }

        ReceptionPostalRecord::create($data + [
            'is_confidential' => $request->boolean('is_confidential'),
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Postal record saved.');
    }

    public function updatePostal(Request $request, ReceptionPostalRecord $postal): RedirectResponse
    {
        $data = $this->validatePostal($request);

        if ($request->hasFile('document_file')) {
            if ($postal->document_path) {
                Storage::disk('public')->delete($postal->document_path);
            }
            $data['document_path'] = $request->file('document_file')->store('reception/postal', 'public');
        }

        $data['is_confidential'] = $request->boolean('is_confidential');
        $postal->update($data);

        return back()->with('success', 'Postal record updated.');
    }

    public function destroyPostal(ReceptionPostalRecord $postal): RedirectResponse
    {
        if ($postal->document_path) {
            Storage::disk('public')->delete($postal->document_path);
        }

        $postal->delete();

        return back()->with('success', 'Postal record deleted.');
    }

    public function calls(Request $request)
    {
        return view('tenant.sms.admin.reception.calls', [
            ...$this->sharedData(),
            'records' => ReceptionCallLog::with('purpose')
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = '%'.$request->string('search')->toString().'%';
                    $query->where(fn ($q) => $q->where('name', 'like', $search)
                        ->orWhere('mobile_no', 'like', $search));
                })
                ->latest()
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function storeCall(Request $request): RedirectResponse
    {
        ReceptionCallLog::create($this->validateCall($request) + [
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Call log saved.');
    }

    public function updateCall(Request $request, ReceptionCallLog $call): RedirectResponse
    {
        $call->update($this->validateCall($request));

        return back()->with('success', 'Call log updated.');
    }

    /**
     * Audit R5: Mark a follow-up call as done.
     */
    public function markFollowUpDone(ReceptionCallLog $call): RedirectResponse
    {
        $call->update(['follow_up_done_at' => now()]);
        return back()->with('success', 'Follow-up marked as done.');
    }

    public function destroyCall(ReceptionCallLog $call): RedirectResponse
    {
        $call->delete();

        return back()->with('success', 'Call log deleted.');
    }

    public function visitors(Request $request)
    {
        return view('tenant.sms.admin.reception.visitors', [
            ...$this->sharedData(),
            'records' => ReceptionVisitorLog::with('purpose')
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = '%'.$request->string('search')->toString().'%';
                    $query->where(fn ($q) => $q->where('name', 'like', $search)
                        ->orWhere('mobile_no', 'like', $search)
                        ->orWhere('token_pass', 'like', $search));
                })
                ->latest()
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function storeVisitor(Request $request): RedirectResponse
    {
        $data = $this->validateVisitor($request);

        // Audit R1: auto-generate token_pass if not provided
        if (empty($data['token_pass'])) {
            $today  = today()->format('Ymd');
            $lastNo = ReceptionVisitorLog::whereDate('visit_date', today())->count() + 1;
            $data['token_pass'] = 'VIS-' . $today . '-' . str_pad($lastNo, 3, '0', STR_PAD_LEFT);
        }

        $visitor = ReceptionVisitorLog::create($data + ['created_by' => Auth::id()]);

        return back()->with('success', "Visitor logged. Token: {$visitor->token_pass}");
    }

    public function updateVisitor(Request $request, ReceptionVisitorLog $visitor): RedirectResponse
    {
        $visitor->update($this->validateVisitor($request));

        return back()->with('success', 'Visitor log updated.');
    }

    /**
     * Audit R2: visitor checkout — mark exit time without full edit.
     */
    public function checkoutVisitor(ReceptionVisitorLog $visitor): RedirectResponse
    {
        if ($visitor->exit_time) {
            return back()->with('error', 'Visitor already checked out at ' . $visitor->exit_time . '.');
        }

        $visitor->update(['exit_time' => now()->format('H:i')]);

        return back()->with('success', "Visitor {$visitor->name} checked out at " . now()->format('H:i') . ".");
    }

    public function destroyVisitor(ReceptionVisitorLog $visitor): RedirectResponse
    {
        $visitor->delete();

        return back()->with('success', 'Visitor log deleted.');
    }

    public function complaints(Request $request)
    {
        return view('tenant.sms.admin.reception.complaints', [
            ...$this->sharedData(),
            'records' => ReceptionComplaint::with(['type', 'assignedUser'])
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = '%'.$request->string('search')->toString().'%';
                    $query->where(fn ($q) => $q->where('complainant_name', 'like', $search)
                        ->orWhere('mobile_no', 'like', $search));
                })
                ->latest()
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function storeComplaint(Request $request): RedirectResponse
    {
        ReceptionComplaint::create($this->validateComplaint($request) + [
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Complaint saved.');
    }

    public function updateComplaint(Request $request, ReceptionComplaint $complaint): RedirectResponse
    {
        $data = $this->validateComplaint($request);

        // Audit R4: enforce solution text when marking resolved
        if ($data['status'] === 'resolved' && empty($data['solution'])) {
            return back()->withErrors(['solution' => 'Please enter the resolution details before marking as resolved.'])
                ->withInput();
        }

        // Auto-set solution_date when resolving
        if ($data['status'] === 'resolved' && empty($data['solution_date'])) {
            $data['solution_date'] = today()->toDateString();
        }

        $complaint->update($data);

        return back()->with('success', 'Complaint updated.');
    }

    public function destroyComplaint(ReceptionComplaint $complaint): RedirectResponse
    {
        $complaint->delete();

        return back()->with('success', 'Complaint deleted.');
    }

    public function config(Request $request)
    {
        $type = $request->query('type', 'reference');
        abort_unless(array_key_exists($type, ReceptionReference::TYPES), 404);

        return view('tenant.sms.admin.reception.config', [
            ...$this->sharedData(),
            'type' => $type,
            'typeLabel' => ReceptionReference::TYPES[$type],
            'records' => ReceptionReference::type($type)
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function storeConfig(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ReceptionReference::TYPES))],
            'name' => ['required', 'string', 'max:255'],
        ]);

        ReceptionReference::firstOrCreate(
            ['type' => $data['type'], 'name' => $data['name']],
            ['created_by' => Auth::id(), 'is_active' => true]
        );

        return back()->with('success', ReceptionReference::TYPES[$data['type']].' saved.');
    }

    public function updateConfig(Request $request, ReceptionReference $reference): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $reference->update([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Configuration updated.');
    }

    public function destroyConfig(ReceptionReference $reference): RedirectResponse
    {
        $reference->delete();

        return back()->with('success', 'Configuration deleted.');
    }

    private function sharedData(): array
    {
        $references = ReceptionReference::active()->orderBy('name')->get()->groupBy('type');

        return [
            'references' => $references,
            'classes'    => ClassModel::getClass(),
            // Audit R6: select only needed columns — not SELECT * on full staff table
            'staff' => User::whereIn('user_type', [1, 2])
                ->where('is_delete', 0)
                ->orderBy('name')
                ->get(['id', 'name', 'last_name', 'user_type']),
        ];
    }

    private function validateEnquiry(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date'],
            'previous_school' => ['nullable', 'string'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'mobile_no' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'no_of_child' => ['nullable', 'integer', 'min:0', 'max:20'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'reference_id' => ['nullable', 'exists:reception_references,id'],
            'response_id' => ['nullable', 'exists:reception_references,id'],
            'response' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'enquiry_date' => ['required', 'date'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'status' => ['nullable', Rule::in(['open', 'follow_up', 'converted', 'closed'])],
        ]);
    }

    private function validatePostal(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(['incoming', 'outgoing'])],
            'reference_no' => ['required', 'string', 'max:255'],
            'sender_title' => ['required', 'string', 'max:255'],
            'receiver_title' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'record_date' => ['required', 'date'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);
    }

    private function validateCall(Request $request): array
    {
        return $request->validate([
            'call_type' => ['required', Rule::in(['incoming', 'outgoing'])],
            'calling_purpose_id' => ['nullable', 'exists:reception_references,id'],
            'name' => ['required', 'string', 'max:255'],
            'mobile_no' => ['required', 'string', 'max:40'],
            'call_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'follow_up_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string'],
        ]);
    }

    private function validateVisitor(Request $request): array
    {
        return $request->validate([
            'visiting_purpose_id' => ['nullable', 'exists:reception_references,id'],
            'name' => ['required', 'string', 'max:255'],
            'mobile_no' => ['nullable', 'string', 'max:40'],
            'visit_date' => ['required', 'date'],
            'entry_time' => ['nullable', 'date_format:H:i'],
            'exit_time' => ['nullable', 'date_format:H:i'],
            'number_of_visitors' => ['required', 'integer', 'min:1', 'max:999'],
            'id_number' => ['nullable', 'string', 'max:255'],
            'token_pass' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);
    }

    private function validateComplaint(Request $request): array
    {
        return $request->validate([
            'complaint_type_id' => ['nullable', 'exists:reception_references,id'],
            'complainant_name' => ['required', 'string', 'max:255'],
            'mobile_no' => ['nullable', 'string', 'max:40'],
            'complaint_date' => ['required', 'date'],
            'solution_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['pending', 'in_progress', 'resolved'])],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'description' => ['nullable', 'string'],
            'solution' => ['nullable', 'string'],
        ]);
    }
}
