<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BatchController extends Controller
{
    public function index()
    {
        $batches = Batch::with('program')
            ->when(request('program_id'), fn ($q) => $q->where('program_id', request('program_id')))
            ->orderByDesc('start_year')
            ->paginate(20);

        return view('tenant.sms.admin.higher_ed.batch.index', [
            'batches'  => $batches,
            'programs' => Program::getActive(),
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.higher_ed.batch.create', [
            'programs' => Program::getActive(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'name'       => ['required', 'string', 'max:100'],
            'start_year' => ['required', 'integer', 'min:2000', 'max:2200'],
            'end_year'   => ['nullable', 'integer', 'min:2000', 'max:2200', 'gte:start_year'],
            'status'     => ['required', 'in:active,completed,upcoming'],
        ]);

        Batch::create([
            'program_id' => $data['program_id'],
            'name'       => trim($data['name']),
            'start_year' => $data['start_year'],
            'end_year'   => $data['end_year'] ?? null,
            'status'     => $data['status'],
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('admin.higher-ed.batches.index')
            ->with('success', 'Batch "' . $request->name . '" created successfully.');
    }

    public function edit(int $id)
    {
        $batch    = Batch::findOrFail($id);
        $programs = Program::getActive();
        return view('tenant.sms.admin.higher_ed.batch.edit', compact('batch', 'programs'));
    }

    public function update(Request $request, int $id)
    {
        $batch = Batch::findOrFail($id);

        $data = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'start_year' => ['required', 'integer', 'min:2000', 'max:2200'],
            'end_year'   => ['nullable', 'integer', 'min:2000', 'max:2200'],
            'status'     => ['required', 'in:active,completed,upcoming'],
        ]);

        $batch->update($data);

        return redirect()->route('admin.higher-ed.batches.index')
            ->with('success', 'Batch updated successfully.');
    }

    public function destroy(int $id)
    {
        $batch = Batch::findOrFail($id);

        if ($batch->enrollments()->count() > 0) {
            return back()->with('error', 'Cannot delete: students are enrolled in this batch.');
        }

        $batch->delete();

        return redirect()->route('admin.higher-ed.batches.index')
            ->with('success', 'Batch deleted.');
    }
}
