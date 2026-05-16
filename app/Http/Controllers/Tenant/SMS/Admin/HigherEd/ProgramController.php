<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Faculty;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramLevel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProgramController extends Controller
{
    public function index()
    {
        return view('tenant.sms.admin.higher_ed.program.index', [
            'getRecord' => Program::getRecord(),
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.higher_ed.program.create', [
            'faculties' => Faculty::getActive(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'faculty_id'     => ['nullable', 'exists:faculties,id'],
            'name'           => ['required', 'string', 'max:150'],
            'code'           => ['nullable', 'string', 'max:20'],
            'degree_level'   => ['required', 'in:bachelor,master,phd,diploma,plus_two'],
            'duration_years' => ['required', 'integer', 'min:1', 'max:10'],
            'affiliation'    => ['required', 'string', 'max:100'],
            'academic_system'=> ['required', 'in:semester,annual'],
            'total_levels'   => ['required', 'integer', 'min:1', 'max:16'],
            'grading_system' => ['required', 'in:neb,percentage,gpa'],
            'description'    => ['nullable', 'string'],
            'status'         => ['required', 'in:0,1'],
        ]);

        DB::transaction(function () use ($data) {
            $program = Program::create([
                'faculty_id'      => $data['faculty_id'] ?? null,
                'name'            => trim($data['name']),
                'code'            => $data['code'] ?? null,
                'degree_level'    => $data['degree_level'],
                'duration_years'  => $data['duration_years'],
                'affiliation'     => trim($data['affiliation']),
                'academic_system' => $data['academic_system'],
                'total_levels'    => $data['total_levels'],
                'grading_system'  => $data['grading_system'],
                'description'     => $data['description'] ?? null,
                'status'          => $data['status'],
                'is_delete'       => 0,
                'created_by'      => Auth::id(),
            ]);

            // Auto-generate semester/year levels
            ProgramLevel::generateForProgram($program);
        });

        return redirect()->route('admin.higher-ed.programs.index')
            ->with('success', 'Program "' . $request->name . '" created with ' . $request->total_levels . ' levels.');
    }

    public function show(int $id)
    {
        $program = Program::with(['faculty', 'levels', 'batches'])->findOrFail($id);
        return view('tenant.sms.admin.higher_ed.program.show', compact('program'));
    }

    public function edit(int $id)
    {
        $program   = Program::findOrFail($id);
        $faculties = Faculty::getActive();
        return view('tenant.sms.admin.higher_ed.program.edit', compact('program', 'faculties'));
    }

    public function update(Request $request, int $id)
    {
        $program = Program::findOrFail($id);

        $data = $request->validate([
            'faculty_id'     => ['nullable', 'exists:faculties,id'],
            'name'           => ['required', 'string', 'max:150'],
            'code'           => ['nullable', 'string', 'max:20'],
            'degree_level'   => ['required', 'in:bachelor,master,phd,diploma,plus_two'],
            'duration_years' => ['required', 'integer', 'min:1', 'max:10'],
            'affiliation'    => ['required', 'string', 'max:100'],
            'grading_system' => ['required', 'in:neb,percentage,gpa'],
            'description'    => ['nullable', 'string'],
            'status'         => ['required', 'in:0,1'],
        ]);

        $program->update([
            'faculty_id'     => $data['faculty_id'] ?? null,
            'name'           => trim($data['name']),
            'code'           => $data['code'] ?? null,
            'degree_level'   => $data['degree_level'],
            'duration_years' => $data['duration_years'],
            'affiliation'    => trim($data['affiliation']),
            'grading_system' => $data['grading_system'],
            'description'    => $data['description'] ?? null,
            'status'         => $data['status'],
        ]);

        return redirect()->route('admin.higher-ed.programs.index')
            ->with('success', 'Program updated successfully.');
    }

    public function destroy(int $id)
    {
        $program = Program::findOrFail($id);

        if ($program->batches()->whereHas('enrollments')->count() > 0) {
            return back()->with('error', 'Cannot delete: students are enrolled in this program.');
        }

        $program->update(['is_delete' => 1]);

        return redirect()->route('admin.higher-ed.programs.index')
            ->with('success', 'Program deleted.');
    }

    public function storeLevel(Request $request, int $programId)
    {
        $program = Program::findOrFail($programId);
        $data = $request->validate([
            'label'        => 'required|string|max:100',
            'level_number' => 'required|integer|min:1',
        ]);

        ProgramLevel::create([
            'program_id'   => $program->id,
            'level_number' => $data['level_number'],
            'label'        => trim($data['label']),
            'level_type'   => $program->isSemesterBased() ? 'semester' : 'annual_year',
            'status'       => 1,
        ]);

        return back()->with('success', 'Level added successfully.');
    }

    public function destroyLevel(int $programId, int $levelId)
    {
        $level = ProgramLevel::where('program_id', $programId)->findOrFail($levelId);
        $level->delete();
        return back()->with('success', 'Level deleted.');
    }

    public function regenerateLevels(int $programId)
    {
        $program = Program::findOrFail($programId);
        ProgramLevel::where('program_id', $program->id)->delete();
        ProgramLevel::generateForProgram($program);
        return back()->with('success', 'Levels regenerated: ' . $program->total_levels . ' levels created.');
    }

    public function getLevels(Program $program)
    {
        $levels = \App\Models\HigherEd\ProgramLevel::where('program_id', $program->id)
            ->where('status', 1)
            ->orderBy('level_number')
            ->get(['id', 'label', 'level_number']);

        return response()->json($levels);
    }
}
