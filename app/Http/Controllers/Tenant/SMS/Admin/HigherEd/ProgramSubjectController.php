<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramLevel;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProgramSubjectController extends Controller
{
    public function index(Program $program)
    {
        $program->load(['levels' => function ($q) {
            $q->orderBy('level_number')->with(['subjects' => function ($q) {
                $q->orderBy('name');
            }]);
        }]);

        $subjectsByLevel = $program->levels->mapWithKeys(fn ($level) => [$level->id => $level->subjects]);

        return view('tenant.sms.admin.higher_ed.program_subjects.index', [
            'program' => $program,
            'subjectsByLevel' => $subjectsByLevel,
        ]);
    }

    public function store(Request $request, Program $program)
    {
        $data = $request->validate([
            'program_level_id'    => ['required', 'integer', 'exists:program_levels,id'],
            'name'                => ['required', 'string', 'max:150'],
            'code'                => ['nullable', 'string', 'max:30'],
            'subject_type'        => ['required', 'in:core,elective,optional'],
            'credit_hour'         => ['nullable', 'numeric', 'min:0', 'max:20'],
            'theory_full_marks'   => ['nullable', 'integer', 'min:0'],
            'theory_pass_marks'   => ['nullable', 'integer', 'min:0'],
            'practical_full_marks'=> ['nullable', 'integer', 'min:0'],
            'practical_pass_marks'=> ['nullable', 'integer', 'min:0'],
            'weekly_periods'      => ['nullable', 'integer', 'min:0'],
        ]);

        Subject::create([
            'program_id'           => $program->id,
            'program_level_id'     => $data['program_level_id'],
            'subject_type'         => $data['subject_type'],
            'name'                 => trim($data['name']),
            'code'                 => $data['code'] ?? null,
            'credit_hour'          => $data['credit_hour'] ?? 0,
            'theory_full_marks'    => $data['theory_full_marks'] ?? 100,
            'theory_pass_marks'    => $data['theory_pass_marks'] ?? 40,
            'practical_full_marks' => $data['practical_full_marks'] ?? 0,
            'practical_pass_marks' => $data['practical_pass_marks'] ?? 0,
            'weekly_periods'       => $data['weekly_periods'] ?? 0,
            'status'               => 1,
            'is_delete'            => 0,
            'created_by'           => Auth::id(),
        ]);

        return back()->with('success', 'Subject added to ' . $program->name . ' successfully.');
    }

    public function destroy(Program $program, Subject $subject)
    {
        abort_unless((int) $subject->program_id === $program->id, 403);

        $subject->update(['is_delete' => 1]);

        return back()->with('success', 'Subject removed.');
    }
}
