<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramLevel;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HESubjectController extends Controller
{
    /**
     * Landing page: pick a program → see subjects by level.
     * URL: GET /admin/higher-ed/subjects?program_id=X
     */
    public function index(Request $request)
    {
        $programs = Program::where('is_delete', 0)->orderBy('name')->get(['id', 'name', 'degree_level', 'affiliation', 'academic_system']);

        $program         = null;
        $subjectsByLevel = collect();
        // Library subjects: general subjects (no program assigned yet) available to pick from
        $librarySubjects = collect();

        if ($programId = $request->query('program_id')) {
            $program = Program::where('is_delete', 0)->with([
                'levels' => fn ($q) => $q->orderBy('level_number'),
            ])->find($programId);

            if ($program) {
                $subjects = Subject::where('program_id', $program->id)
                    ->where('is_delete', 0)
                    ->orderBy('name')
                    ->get();

                $subjectsByLevel = $program->levels->mapWithKeys(
                    fn ($level) => [$level->id => $subjects->where('program_level_id', $level->id)->values()]
                );

                // Library = the visible subject catalog. Already assigned HE subjects
                // stay visible below, but the UI/backend prevent assigning them again.
                $librarySubjects = Subject::with('programLevel.program')
                    ->where('is_delete', 0)
                    ->where('status', 0)
                    ->orderBy('name')
                    ->get();
            }
        }

        return view('tenant.sms.admin.higher_ed.subjects.index', compact(
            'programs', 'program', 'subjectsByLevel', 'librarySubjects'
        ));
    }

    /**
     * Store a new subject for a program level.
     * POST /admin/higher-ed/subjects
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'program_id'           => ['required', 'integer', 'exists:programs,id'],
            'program_level_id'     => ['required', 'integer', 'exists:program_levels,id'],
            'name'                 => ['required', 'string', 'max:150'],
            'code'                 => ['nullable', 'string', 'max:30'],
            'type'                 => ['required', 'in:0,1'],
            'credit_hour'          => ['nullable', 'numeric', 'min:0', 'max:20'],
            'theory_full_marks'    => ['nullable', 'integer', 'min:0'],
            'theory_pass_marks'    => ['nullable', 'integer', 'min:0'],
            'practical_full_marks' => ['nullable', 'integer', 'min:0'],
            'practical_pass_marks' => ['nullable', 'integer', 'min:0'],
            'weekly_periods'       => ['nullable', 'integer', 'min:0'],
        ]);

        $name = trim($data['name']);
        $code = blank($data['code'] ?? null) ? null : trim($data['code']);

        $existing = Subject::where('name', $name)->first();

        if ($existing) {
            if ($code && Subject::where('code', $code)->where('id', '!=', $existing->id)->exists()) {
                return redirect()
                    ->route('admin.higher-ed.subjects.index', ['program_id' => $data['program_id']])
                    ->with('error', "Subject code {$code} already exists in the subject library.");
            }

            if ($existing->program_level_id && (int) $existing->program_level_id !== (int) $data['program_level_id']) {
                $levelLabel = $existing->programLevel?->label ?: 'another HE level';

                return redirect()
                    ->route('admin.higher-ed.subjects.index', ['program_id' => $data['program_id']])
                    ->with('error', "{$name} already exists in the subject library and is assigned to {$levelLabel}.");
            }

            $existing->update([
                'program_id'           => $data['program_id'],
                'program_level_id'     => $data['program_level_id'],
                'subject_type'         => 'core',
                'type'                 => $data['type'],
                'code'                 => $code ?: $existing->code,
                'credit_hour'          => $data['credit_hour'] ?? $existing->credit_hour ?? 0,
                'theory_full_marks'    => $data['theory_full_marks'] ?? $existing->theory_full_marks ?? 100,
                'theory_pass_marks'    => $data['theory_pass_marks'] ?? $existing->theory_pass_marks ?? 40,
                'practical_full_marks' => $data['practical_full_marks'] ?? $existing->practical_full_marks ?? 0,
                'practical_pass_marks' => $data['practical_pass_marks'] ?? $existing->practical_pass_marks ?? 0,
                'status'               => 0,
                'is_delete'            => 0,
            ]);

            return redirect()->route('admin.higher-ed.subjects.index', ['program_id' => $data['program_id']])
                ->with('success', 'Existing library subject assigned to this level.');
        }

        if ($code && Subject::where('code', $code)->exists()) {
            return redirect()
                ->route('admin.higher-ed.subjects.index', ['program_id' => $data['program_id']])
                ->with('error', "Subject code {$code} already exists in the subject library.");
        }

        Subject::create([
            'program_id'           => $data['program_id'],
            'program_level_id'     => $data['program_level_id'],
            'subject_type'         => 'core',
            'type'                 => $data['type'],
            'name'                 => $name,
            'code'                 => $code,
            'credit_hour'          => $data['credit_hour'] ?? 0,
            'theory_full_marks'    => $data['theory_full_marks'] ?? 100,
            'theory_pass_marks'    => $data['theory_pass_marks'] ?? 40,
            'practical_full_marks' => $data['practical_full_marks'] ?? 0,
            'practical_pass_marks' => $data['practical_pass_marks'] ?? 0,
            'status'               => 0,
            'is_delete'            => 0,
            'created_by'           => Auth::id(),
        ]);

        return redirect()->route('admin.higher-ed.subjects.index', ['program_id' => $data['program_id']])
            ->with('success', 'Subject added successfully.');
    }

    /**
     * Update an existing HE subject.
     * PUT /admin/higher-ed/subjects/{subject}
     */
    public function update(Request $request, Subject $subject)
    {
        // Verify it's an HE subject
        abort_unless($subject->program_id, 403, 'This is not a Higher Education subject.');

        $data = $request->validate([
            'name'                 => ['required', 'string', 'max:150'],
            'code'                 => ['nullable', 'string', 'max:30'],
            'type'                 => ['required', 'in:0,1'],
            'credit_hour'          => ['nullable', 'numeric', 'min:0', 'max:20'],
            'theory_full_marks'    => ['nullable', 'integer', 'min:0'],
            'theory_pass_marks'    => ['nullable', 'integer', 'min:0'],
            'practical_full_marks' => ['nullable', 'integer', 'min:0'],
            'practical_pass_marks' => ['nullable', 'integer', 'min:0'],
            'status'               => ['nullable', 'in:0,1'],
        ]);

        $subject->update($data);

        return redirect()->route('admin.higher-ed.subjects.index', ['program_id' => $subject->program_id])
            ->with('success', 'Subject updated.');
    }

    /**
     * Soft-delete a subject.
     * DELETE /admin/higher-ed/subjects/{subject}
     */
    public function destroy(Subject $subject)
    {
        abort_unless($subject->program_id, 403, 'This is not a Higher Education subject.');

        $programId = $subject->program_id;
        $subject->update(['is_delete' => 1]);

        return redirect()->route('admin.higher-ed.subjects.index', ['program_id' => $programId])
            ->with('success', 'Subject removed.');
    }

    /**
     * Assign existing subjects from the general library to an HE level.
     * POST /admin/higher-ed/subjects/assign-library
     *
     * Sets program_id + program_level_id on the chosen subjects,
     * effectively moving them from the general pool into this HE level.
     */
    public function assignFromLibrary(Request $request)
    {
        $data = $request->validate([
            'program_id'       => ['required', 'integer', 'exists:programs,id'],
            'program_level_id' => ['required', 'integer', 'exists:program_levels,id'],
            'subject_ids'      => ['required', 'array', 'min:1'],
            'subject_ids.*'    => ['integer', 'exists:subjects,id'],
        ]);

        // Only update subjects that are not already assigned to an HE level.
        // Assigned subjects remain visible in the library as read-only context.
        $updated = Subject::whereIn('id', $data['subject_ids'])
            ->whereNull('program_level_id')
            ->where('is_delete', 0)
            ->update([
                'program_id'       => $data['program_id'],
                'program_level_id' => $data['program_level_id'],
            ]);

        $message = $updated > 0
            ? "{$updated} subject(s) assigned to this level from the library."
            : 'No subjects were assigned (they may already be assigned to another HE level).';

        return redirect()
            ->route('admin.higher-ed.subjects.index', ['program_id' => $data['program_id']])
            ->with($updated > 0 ? 'success' : 'error', $message);
    }

    /**
     * AJAX: return levels for a program (used by the Add Subject modal).
     * GET /admin/higher-ed/subjects/levels?program_id=X
     */
    public function getLevels(Request $request)
    {
        $levels = ProgramLevel::where('program_id', $request->program_id)
            ->orderBy('level_number')
            ->get(['id', 'label', 'level_number']);

        return response()->json($levels);
    }

    /**
     * AJAX: return subjects for a program level.
     * GET /admin/higher-ed/subjects/by-level?level_id=X
     */
    public function byLevel(Request $request)
    {
        $subjects = Subject::where('program_level_id', $request->level_id)
            ->where('is_delete', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'credit_hour', 'type']);

        return response()->json(['subjects' => $subjects]);
    }
}
