<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AssignClassTeacherModel;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/profile
     */
    public function show(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()));
    }

    /**
     * POST /api/v1/profile/update
     * Allows updating safe profile fields only — mobile number, address.
     * Password changes must go through /auth/change-password.
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'mobile_number'   => ['nullable', 'string', 'max:20'],
            'current_address' => ['nullable', 'string', 'max:500'],
            'facebook'        => ['nullable', 'url', 'max:255'],
            'twitter'         => ['nullable', 'url', 'max:255'],
            'linkedin'        => ['nullable', 'url', 'max:255'],
        ]);

        $user = $request->user();

        $user->update($request->only([
            'mobile_number',
            'current_address',
            'facebook',
            'twitter',
            'linkedin',
        ]));

        return $this->success(new UserResource($user->fresh()), 'Profile updated successfully.');
    }

    /**
     * GET /api/v1/me/teaching-context
     *
     * Returns the teacher's assigned subjects + classes/sections so the
     * Flutter assign-homework / create-assignment form can show dropdowns
     * instead of free-text fields.
     *
     * Only meaningful for user_type = 2 (teacher).
     * Other roles get an empty payload (not an error — keeps client simple).
     *
     * Response shape:
     * {
     *   subjects: [{id, name}],                     — unique subject list
     *   classes:  [{id, name, section_id, section_name}],  — assigned class+section combos
     *   default_class_id:   int|null,
     *   default_section_id: int|null,
     * }
     */
    public function teachingContext(Request $request): JsonResponse
    {
        $user = $request->user();

        if ((int) $user->user_type !== 2) {
            return $this->success([
                'subjects'           => [],
                'classes'            => [],
                'default_class_id'   => null,
                'default_section_id' => null,
            ]);
        }

        $rows = DB::table('assign_class_teachers')
            ->select(
                'classes.id   as class_id',
                'classes.name as class_name',
                'class_sections.id   as section_id',
                'class_sections.name as section_name',
                'subjects.id   as subject_id',
                'subjects.name as subject_name',
            )
            ->join('classes',        'classes.id',        '=', 'assign_class_teachers.class_id')
            ->join('class_sections', 'class_sections.id', '=', 'assign_class_teachers.section_id')
            ->join('class_subjects', 'class_subjects.class_id', '=', 'classes.id')
            ->join('subjects',       'subjects.id',       '=', 'class_subjects.subject_id')
            ->where('assign_class_teachers.teacher_id', $user->id)
            ->where('assign_class_teachers.is_delete',  0)
            ->where('subjects.is_delete', 0)
            ->where('class_subjects.is_delete', 0)
            ->groupBy('classes.id', 'class_sections.id', 'subjects.id')
            ->orderBy('classes.name')
            ->orderBy('subjects.name')
            ->get();

        // Unique subjects
        $subjects = $rows->unique('subject_id')
            ->values()
            ->map(fn($r) => ['id' => $r->subject_id, 'name' => $r->subject_name]);

        // Unique class+section combos
        $classes = $rows->unique(fn($r) => $r->class_id . '-' . $r->section_id)
            ->values()
            ->map(fn($r) => [
                'id'           => $r->class_id,
                'name'         => $r->class_name,
                'section_id'   => $r->section_id,
                'section_name' => $r->section_name,
            ]);

        return $this->success([
            'subjects'           => $subjects,
            'classes'            => $classes,
            'default_class_id'   => $user->class_id   ?? ($classes->first()?->offsetGet('id')),
            'default_section_id' => $user->section_id ?? ($classes->first()?->offsetGet('section_id')),
        ]);
    }
}
