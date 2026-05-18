<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\HESection;
use App\Models\HigherEd\LevelEnrollment;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\ProgramLevel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProgramEnrollmentController extends Controller
{
    public function index()
    {
        return view('tenant.sms.admin.higher_ed.enrollment.index', [
            'getRecord' => ProgramEnrollment::getRecord(),
            'programs'  => Program::getActive(),
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.higher_ed.enrollment.create', [
            'programs' => Program::with('batches')->where('is_delete', 0)->where('status', 1)->get(),
            // Only HE students: user_type=3, no K-12 class assigned (class_id IS NULL)
            'students' => User::where('user_type', 3)
                              ->where('is_delete', 0)
                              ->whereNull('class_id')
                              ->orderBy('name')
                              ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id'        => ['required', 'exists:users,id'],
            'program_id'        => ['required', 'exists:programs,id'],
            'batch_id'          => ['required', 'exists:batches,id'],
            'he_section_id'     => ['nullable', 'exists:he_sections,id'],
            'enrollment_number' => ['nullable', 'string', 'max:50'],
            'symbol_number'     => ['nullable', 'string', 'max:50'],
            'enrollment_date'   => ['nullable', 'date'],
            'status'            => ['required', 'in:active,completed,dropped,transferred'],
        ]);

        // Prevent duplicate enrollment in same program + batch
        $exists = ProgramEnrollment::where('student_id', $data['student_id'])
            ->where('program_id', $data['program_id'])
            ->where('batch_id', $data['batch_id'])
            ->where('status', '!=', 'dropped')
            ->exists();

        if ($exists) {
            return back()->withInput()
                ->with('error', 'This student is already enrolled in that program and batch.');
        }

        $symbolNumber = $data['symbol_number'] ?? null;

        DB::transaction(function () use ($data, $symbolNumber) {
            $enrollment = ProgramEnrollment::create([
                'student_id'        => $data['student_id'],
                'program_id'        => $data['program_id'],
                'batch_id'          => $data['batch_id'],
                'he_section_id'     => $data['he_section_id'] ?? null,
                'enrollment_number' => $data['enrollment_number'] ?? null,
                'enrollment_date'   => $data['enrollment_date'] ?? now()->toDateString(),
                'status'            => $data['status'],
                'created_by'        => Auth::id(),
            ]);

            // Auto-enroll in the first level
            $firstLevel = ProgramLevel::where('program_id', $data['program_id'])
                ->orderBy('level_number')
                ->first();

            if ($firstLevel) {
                LevelEnrollment::create([
                    'program_enrollment_id' => $enrollment->id,
                    'program_level_id'      => $firstLevel->id,
                    'symbol_number'         => $symbolNumber,
                    'status'                => 'enrolled',
                    'created_by'            => Auth::id(),
                ]);
            }
        });

        return redirect()->route('admin.higher-ed.enrollments.index')
            ->with('success', 'Student enrolled successfully and placed in the first level.');
    }

    public function show(int $id)
    {
        $enrollment = ProgramEnrollment::with([
            'student', 'program', 'batch', 'heSection',
            'levelEnrollments.level',
            'levelEnrollments.subjectEnrollments.subject',
        ])->findOrFail($id);

        return view('tenant.sms.admin.higher_ed.enrollment.show', compact('enrollment'));
    }

    public function edit(int $id)
    {
        $enrollment = ProgramEnrollment::with(['program', 'batch', 'heSection'])->findOrFail($id);
        $batches    = Batch::forProgram($enrollment->program_id);

        // Sections available for the same program + first level + batch
        $firstLevel = ProgramLevel::where('program_id', $enrollment->program_id)
            ->orderBy('level_number')
            ->first();

        $sections = $firstLevel
            ? HESection::where('program_id', $enrollment->program_id)
                ->where('program_level_id', $firstLevel->id)
                ->where('batch_id', $enrollment->batch_id)
                ->where('is_delete', 0)
                ->orderBy('name')
                ->get()
            : collect();

        return view('tenant.sms.admin.higher_ed.enrollment.edit', compact('enrollment', 'batches', 'sections'));
    }

    public function update(Request $request, int $id)
    {
        $enrollment = ProgramEnrollment::findOrFail($id);

        $data = $request->validate([
            'enrollment_number' => ['nullable', 'string', 'max:50'],
            'enrollment_date'   => ['nullable', 'date'],
            'he_section_id'     => ['nullable', 'exists:he_sections,id'],
            'status'            => ['required', 'in:active,completed,dropped,transferred'],
            'remarks'           => ['nullable', 'string'],
        ]);

        $enrollment->update($data);

        return redirect()->route('admin.higher-ed.enrollments.show', $id)
            ->with('success', 'Enrollment updated.');
    }

    /** Ajax — get batches for a program (used in create form dropdown) */
    public function getBatches(int $programId)
    {
        $batches = Batch::forProgram($programId)->map(fn ($b) => [
            'id'   => $b->id,
            'name' => $b->name,
        ]);

        return response()->json($batches);
    }
}
