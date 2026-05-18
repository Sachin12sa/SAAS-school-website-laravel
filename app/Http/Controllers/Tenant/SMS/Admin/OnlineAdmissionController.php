<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use Illuminate\Http\Request;

class OnlineAdmissionController extends Controller
{
    public function index(Request $request)
    {
        $admissions = Admission::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%'.trim($request->search).'%';
                $q->where(function ($inner) use ($search) {
                    $inner->where('student_name', 'like', $search)
                        ->orWhere('parent_name', 'like', $search)
                        ->orWhere('parent_email', 'like', $search)
                        ->orWhere('parent_phone', 'like', $search);
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = Admission::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('tenant.sms.admin.admission.online', compact('admissions', 'counts'));
    }

    public function update(Request $request, Admission $admission)
    {
        abort_unless((string) $admission->tenant_id === (string) tenant('id'), 404);
        $data = $request->validate(['status' => ['required', 'in:pending,reviewing,accepted,rejected']]);
        $admission->update($data);

        return back()->with('success', 'Online admission status updated.');
    }
}
