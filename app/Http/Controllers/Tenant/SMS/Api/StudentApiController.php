<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudentResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/students
     * Teacher: students in their assigned sections.
     * Admin: all students (filterable by class_id, section_id, name).
     * Student/Parent: forbidden.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('You do not have permission to view the student list.', 403);
        }

        $sectionIds = [];
        $classIds   = [];

        if ((int) $user->user_type === 2) {
            // Teacher — restrict to their assigned sections
            $scope      = $user->teacherScope();
            $sectionIds = $scope->assignedSectionIds();
            $classIds   = $scope->assignedClassIds();
        }

        $students = User::getStudent($sectionIds, $classIds);

        return response()->json([
            'success'    => true,
            'data'       => StudentResource::collection($students->getCollection()),
            'pagination' => [
                'current_page' => $students->currentPage(),
                'last_page'    => $students->lastPage(),
                'per_page'     => $students->perPage(),
                'total'        => $students->total(),
                'has_more'     => $students->hasMorePages(),
            ],
        ]);
    }

    /**
     * GET /api/v1/students/{id}
     * Teacher/Admin: view a specific student's profile.
     */
    public function show(int $id, Request $request): JsonResponse
    {
        $user = $request->user();

        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('You do not have permission to view student profiles.', 403);
        }

        $student = User::where('user_type', 3)->where('is_delete', 0)->find($id);

        if (! $student) {
            return $this->error('Student not found.', 404);
        }

        return $this->success(new StudentResource($student));
    }
}
