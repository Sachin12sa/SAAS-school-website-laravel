<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Faculty;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\Batch;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HigherEdApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/higher-ed/overview
     * Returns faculties, programs, active batches, enrollment counts.
     * Accessible to admin (user_type=1) and principal/vice-principal.
     */
    public function overview(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            if (! in_array((int) $user->user_type, [1, 2]) &&
                ! in_array($user->designation ?? '', ['principal', 'vice_principal'])) {
                return $this->error('Not authorised.', 403);
            }

            // Faculties with program count
            $faculties = Faculty::where('is_delete', 0)
                ->where('status', 1)
                ->withCount(['programs' => fn ($q) => $q->where('is_delete', 0)->where('status', 1)])
                ->orderBy('name')
                ->get()
                ->map(fn ($f) => [
                    'id'             => $f->id,
                    'name'           => $f->name,
                    'description'    => $f->description ?? '',
                    'programs_count' => $f->programs_count,
                ]);

            // Programs with faculty name + enrollment count
            $programs = Program::with('faculty')
                ->where('is_delete', 0)
                ->where('status', 1)
                ->withCount('batches')
                ->orderBy('name')
                ->get()
                ->map(fn ($p) => [
                    'id'             => $p->id,
                    'name'           => $p->name,
                    'code'           => $p->code ?? '',
                    'degree_level'   => $p->degree_level ?? '',
                    'duration_years' => $p->duration_years ?? '',
                    'academic_system'=> $p->academic_system ?? '',
                    'faculty_name'   => $p->faculty?->name ?? '',
                    'batches_count'  => $p->batches_count,
                ]);

            // Total enrollments
            $totalEnrollments = ProgramEnrollment::count();
            $activeEnrollments = ProgramEnrollment::where('status', 'enrolled')->count();

            // Active batches
            $batches = Batch::where('status', 'active')
                ->with('program:id,name,code')
                ->orderByDesc('start_year')
                ->limit(10)
                ->get()
                ->map(fn ($b) => [
                    'id'           => $b->id,
                    'batch_name'   => $b->name ?? ($b->start_year . '-' . $b->end_year),
                    'program_name' => $b->program?->name ?? '',
                    'program_code' => $b->program?->code ?? '',
                    'start_year'   => $b->start_year ?? '',
                    'end_year'     => $b->end_year ?? '',
                ]);

            return $this->success([
                'faculties'          => $faculties,
                'programs'           => $programs,
                'active_batches'     => $batches,
                'total_enrollments'  => $totalEnrollments,
                'active_enrollments' => $activeEnrollments,
                'total_programs'     => $programs->count(),
                'total_faculties'    => $faculties->count(),
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch higher ed overview: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/v1/higher-ed/enrollments
     * Paginated list of program enrollments.
     * Optional filters: ?program_id=, ?batch_id=, ?status=, ?search=
     */
    public function enrollments(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            if (! in_array((int) $user->user_type, [1, 2]) &&
                ! in_array($user->designation ?? '', ['principal', 'vice_principal'])) {
                return $this->error('Not authorised.', 403);
            }

            $perPage = min((int) $request->get('per_page', 30), 200);

            $enrollments = ProgramEnrollment::with([
                    'student:id,name,last_name,email,mobile_number,profile_pic',
                    'program:id,name,code,degree_level',
                    'batch:id,batch_name,start_year,end_year',
                    'heSection:id,name',
                ])
                ->when($request->filled('program_id'), fn ($q) =>
                    $q->where('program_id', $request->input('program_id')))
                ->when($request->filled('batch_id'), fn ($q) =>
                    $q->where('batch_id', $request->input('batch_id')))
                ->when($request->filled('status'), fn ($q) =>
                    $q->where('status', $request->input('status')))
                ->when($request->filled('search'), fn ($q) =>
                    $q->whereHas('student', fn ($s) =>
                        $s->where('name', 'like', '%' . $request->input('search') . '%')
                          ->orWhere('last_name', 'like', '%' . $request->input('search') . '%')
                    ))
                ->orderByDesc('id')
                ->paginate($perPage);

            $items = $enrollments->getCollection()->map(fn ($e) => [
                'id'                => $e->id,
                'enrollment_number' => $e->enrollment_number ?? '',
                'enrollment_date'   => $e->enrollment_date?->format('Y-m-d') ?? '',
                'status'            => $e->status ?? 'enrolled',
                'student_name'      => trim(($e->student?->name ?? '') . ' ' . ($e->student?->last_name ?? '')),
                'student_email'     => $e->student?->email ?? '',
                'student_phone'     => $e->student?->mobile_number ?? '',
                'program_name'      => $e->program?->name ?? '',
                'program_code'      => $e->program?->code ?? '',
                'degree_level'      => $e->program?->degree_level ?? '',
                'batch_name'        => $e->batch?->name ?? ($e->batch ? $e->batch->start_year . '-' . $e->batch->end_year : ''),
                'section_name'      => $e->heSection?->name ?? '',
            ]);

            return $this->success([
                'enrollments'  => $items,
                'total'        => $enrollments->total(),
                'current_page' => $enrollments->currentPage(),
                'last_page'    => $enrollments->lastPage(),
            ]);
        } catch (\Throwable $e) {
            return $this->error('Failed to fetch enrollments: ' . $e->getMessage(), 500);
        }
    }
}
