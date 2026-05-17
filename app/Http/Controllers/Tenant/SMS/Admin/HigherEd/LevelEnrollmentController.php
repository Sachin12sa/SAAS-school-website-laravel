<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\LevelEnrollment;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\ProgramLevel;
use App\Models\HigherEd\SubjectEnrollment;
use App\Models\Subject;
use App\Services\HigherEd\GpaCalculationService;
use App\Services\HigherEd\ProgramProgressionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LevelEnrollmentController extends Controller
{
    public function __construct(
        private ProgramProgressionService $progression,
        private GpaCalculationService $gpa,
    ) {}

    public function index(int $enrollmentId)
    {
        $enrollment = ProgramEnrollment::with([
            'program.levels',
            'levelEnrollments.level',
            'levelEnrollments.subjectEnrollments.subject',
        ])->findOrFail($enrollmentId);

        $availableLevels = ProgramLevel::forProgram($enrollment->program_id);
        $subjects        = Subject::where('program_id', $enrollment->program_id)
            ->where('is_delete', 0)
            ->get();

        return view('tenant.sms.admin.higher_ed.level.index', compact(
            'enrollment', 'availableLevels', 'subjects'
        ));
    }

    public function store(Request $request, int $enrollmentId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);

        $data = $request->validate([
            'program_level_id'   => ['required', 'exists:program_levels,id'],
            'academic_session_id'=> ['nullable', 'integer'],
            'symbol_number'      => ['nullable', 'string', 'max:50'],
            'subject_ids'        => ['nullable', 'array'],
            'subject_ids.*'      => ['exists:subjects,id'],
        ]);

        DB::transaction(function () use ($enrollment, $data) {
            $level = LevelEnrollment::create([
                'program_enrollment_id' => $enrollment->id,
                'program_level_id'      => $data['program_level_id'],
                'academic_session_id'   => $data['academic_session_id'] ?? null,
                'symbol_number'         => $data['symbol_number'] ?? null,
                'status'                => 'enrolled',
                'created_by'            => Auth::id(),
            ]);

            foreach ($data['subject_ids'] ?? [] as $subjectId) {
                SubjectEnrollment::create([
                    'level_enrollment_id' => $level->id,
                    'subject_id'          => $subjectId,
                    'enrollment_type'     => 'regular',
                    'status'              => 'enrolled',
                    'created_by'          => Auth::id(),
                ]);
            }
        });

        return redirect()->route('admin.higher-ed.enrollments.levels.index', $enrollmentId)
            ->with('success', 'Level enrollment created.');
    }

    public function update(Request $request, int $enrollmentId, int $levelId)
    {
        $levelEnrollment = LevelEnrollment::findOrFail($levelId);

        $data = $request->validate([
            'action'             => ['required', 'in:promote,back,fail,update'],
            'failed_subject_ids' => ['nullable', 'array'],
            'failed_subject_ids.*'=> ['exists:subjects,id'],
            'symbol_number'      => ['nullable', 'string', 'max:50'],
            'gpa'                => ['nullable', 'numeric', 'min:0', 'max:4'],
            'percentage'         => ['nullable', 'numeric', 'min:0', 'max:100'],
            'remarks'            => ['nullable', 'string'],
        ]);

        switch ($data['action']) {
            case 'promote':
                $results = $this->gpa->calculateForLevel($levelEnrollment);
                $next    = $this->progression->promoteToNextLevel($levelEnrollment, $results);
                $msg     = $next
                    ? 'Student promoted to ' . $next->level?->label
                    : 'Student has completed the program.';
                break;

            case 'back':
                $this->progression->markAsBack($levelEnrollment, $data['failed_subject_ids'] ?? []);
                $msg = 'Student marked for back exam in ' . count($data['failed_subject_ids'] ?? []) . ' subject(s).';
                break;

            case 'fail':
                $this->progression->markAsFailed($levelEnrollment);
                $msg = 'Level marked as failed.';
                break;

            case 'update':
                $levelEnrollment->update([
                    'symbol_number' => $data['symbol_number'] ?? $levelEnrollment->symbol_number,
                    'gpa'        => $data['gpa'] ?? $levelEnrollment->gpa,
                    'percentage' => $data['percentage'] ?? $levelEnrollment->percentage,
                    'remarks'    => $data['remarks'] ?? $levelEnrollment->remarks,
                ]);
                $msg = 'Level record updated.';
                break;
        }

        return redirect()->route('admin.higher-ed.enrollments.levels.index', $enrollmentId)
            ->with('success', $msg);
    }
}
