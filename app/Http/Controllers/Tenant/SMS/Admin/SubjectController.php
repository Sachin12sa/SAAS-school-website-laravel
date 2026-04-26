<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Traits\Exportable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    use Exportable;

    public function index()
    {
        return view('tenant.sms.admin.subject.list', [
            'getRecord' => Subject::getRecord(),
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.subject.add');
    }

    public function store(Request $request)
    {
        $tenantId = tenant('id');

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('subjects', 'name')
                    ->where('tenant_id', $tenantId)
                    ->where('is_delete', 0),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('subjects', 'code')
                    ->where('tenant_id', $tenantId)
                    ->where('is_delete', 0),
            ],
            'author' => ['nullable', 'string', 'max:120'],
            'type' => ['required', 'in:0,1'],
            'theory_credit_hour' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'practical_credit_hour' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'calculate_marks' => ['required', 'boolean'],
            'status' => ['required', 'in:0,1'],
        ]);

        Subject::create([
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'author' => blank($data['author'] ?? null) ? null : trim($data['author']),
            'type' => $data['type'],
            'theory_credit_hour' => $data['theory_credit_hour'],
            'practical_credit_hour' => $data['practical_credit_hour'],
            'calculate_marks' => $data['calculate_marks'],
            'status' => $data['status'],
            'is_delete' => 0,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('admin.sms.subjects.index')
            ->with('success', 'Subject "' . $data['name'] . '" created successfully.');
    }

    public function edit(int $id)
    {
        return view('tenant.sms.admin.subject.edit', [
            'getRecord' => Subject::findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $subject = Subject::findOrFail($id);
        $tenantId = tenant('id');

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('subjects', 'name')
                    ->ignore($subject->id)
                    ->where('tenant_id', $tenantId)
                    ->where('is_delete', 0),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('subjects', 'code')
                    ->ignore($subject->id)
                    ->where('tenant_id', $tenantId)
                    ->where('is_delete', 0),
            ],
            'author' => ['nullable', 'string', 'max:120'],
            'type' => ['required', 'in:0,1'],
            'theory_credit_hour' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'practical_credit_hour' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'calculate_marks' => ['required', 'boolean'],
            'status' => ['required', 'in:0,1'],
        ]);

        $subject->update([
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'author' => blank($data['author'] ?? null) ? null : trim($data['author']),
            'type' => $data['type'],
            'theory_credit_hour' => $data['theory_credit_hour'],
            'practical_credit_hour' => $data['practical_credit_hour'],
            'calculate_marks' => $data['calculate_marks'],
            'status' => $data['status'],
        ]);

        return redirect()->route('admin.sms.subjects.index')
            ->with('success', 'Subject updated successfully.');
    }

    public function destroy(int $id)
    {
        $subject = Subject::findOrFail($id);
        $subject->update(['is_delete' => 1]);

        return redirect()->route('admin.sms.subjects.index')
            ->with('success', 'Subject deleted.');
    }

    protected function getExportData()
    {
        return Subject::where('is_delete', 0)
            ->orderBy('name')
            ->get()
            ->map(fn (Subject $subject) => [
                'name' => $subject->name,
                'code' => $subject->code,
                'author' => $subject->author,
                'type' => $subject->type == 0 ? 'Theory' : 'Practical',
                'theory_credit_hour' => $subject->theory_credit_hour,
                'practical_credit_hour' => $subject->practical_credit_hour,
                'calculate_marks' => $subject->calculate_marks ? 'Yes' : 'No',
                'status' => $subject->status == 0 ? 'Active' : 'Inactive',
                'created_at' => optional($subject->created_at)->format('Y-m-d'),
            ]);
    }

    protected function exportColumns(): array
    {
        return ['Name', 'Code', 'Author', 'Type', 'Theory Credit', 'Practical Credit', 'Calculate Marks', 'Status', 'Created Date'];
    }

    protected function exportFilename(): string
    {
        return 'subjects';
    }
}
