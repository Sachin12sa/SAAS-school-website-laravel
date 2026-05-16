<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\LevelEnrollment;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramEnrollment;
use App\Services\HigherEd\GpaCalculationService;

class GpaReportController extends Controller
{
    public function __construct(private GpaCalculationService $gpa) {}

    public function index()
    {
        $programs = Program::getActive();
        $batches  = request('program_id')
            ? Batch::forProgram(request('program_id'))
            : collect();

        $enrollments = collect();

        if (request('batch_id')) {
            $enrollments = ProgramEnrollment::with([
                'student',
                'program',
                'batch',
                'levelEnrollments.level',
                'levelEnrollments.subjectEnrollments.subject',
            ])
            ->where('batch_id', request('batch_id'))
            ->when(request('status'), fn ($q) => $q->where('status', request('status')))
            ->orderBy('enrollment_number')
            ->get();
        }

        return view('tenant.sms.admin.higher_ed.reports.gpa', compact('programs', 'batches', 'enrollments'));
    }

    public function transcript(int $enrollmentId)
    {
        $enrollment = ProgramEnrollment::with([
            'student',
            'program.faculty',
            'batch',
            'levelEnrollments' => fn ($q) => $q->orderBy('id'),
            'levelEnrollments.level',
            'levelEnrollments.subjectEnrollments.subject',
        ])->findOrFail($enrollmentId);

        // Calculate GPA per level (in case it wasn't saved)
        $levelResults = $enrollment->levelEnrollments->map(function ($le) {
            $results = $this->gpa->calculateForLevel($le);
            return [
                'level'        => $le->level,
                'status'       => $le->status,
                'gpa'          => $le->gpa ?? $results['gpa'],
                'cgpa'         => $le->cgpa ?? $results['cgpa'],
                'percentage'   => $le->percentage ?? $results['percentage'],
                'subjects'     => $le->subjectEnrollments,
            ];
        });

        $finalCgpa = $enrollment->levelEnrollments
            ->where('status', 'passed')
            ->whereNotNull('cgpa')
            ->last()
            ?->cgpa;

        return view('tenant.sms.admin.higher_ed.reports.transcript', compact(
            'enrollment', 'levelResults', 'finalCgpa'
        ));
    }
}
