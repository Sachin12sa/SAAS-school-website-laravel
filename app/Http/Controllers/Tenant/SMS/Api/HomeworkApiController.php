<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\HomeworkModel;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeworkApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/homework
     * - Student: homework for their class/section
     * - Teacher: homework they created
     * - Parent: homework for their children (uses first child's class by default)
     */
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = HomeworkModel::with(['classModel', 'section', 'subject', 'creator'])
            ->where('is_delete', 0)
            ->orderByDesc('homework_date');

        if ((int) $user->user_type === 3) {
            // Student
            $query->where('class_id', $user->class_id)
                  ->where(fn($q) => $q->where('section_id', $user->section_id)->orWhereNull('section_id'));
        } elseif ((int) $user->user_type === 2) {
            // Teacher
            $query->where('created_by', $user->id);
        } elseif ((int) $user->user_type === 4) {
            // Parent — use student_id param or first child's class
            if ($request->filled('student_id')) {
                $student = \App\Models\User::find($request->input('student_id'));
                if ($student) {
                    $query->where('class_id', $student->class_id)
                          ->where(fn($q) => $q->where('section_id', $student->section_id)->orWhereNull('section_id'));
                }
            }
        } elseif ((int) $user->user_type === 1) {
            // Admin — optional filters
            if ($request->filled('class_id')) {
                $query->where('class_id', $request->input('class_id'));
            }
        }

        // Optional date filters
        if ($request->filled('from')) {
            $query->where('homework_date', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->where('homework_date', '<=', $request->input('to'));
        }

        $perPage  = min((int) $request->input('per_page', 15), 50);
        $homework = $query->paginate($perPage);

        return $this->paginated($homework->through(fn($hw) => $this->formatHomework($hw)));
    }

    /**
     * GET /api/v1/homework/{id}
     */
    public function show(int $id): JsonResponse
    {
        $hw = HomeworkModel::with(['classModel', 'section', 'subject', 'creator'])
            ->where('is_delete', 0)
            ->find($id);

        if (! $hw) {
            return $this->error('Homework not found.', 404);
        }

        return $this->success($this->formatHomework($hw, full: true));
    }

    private function formatHomework($hw, bool $full = false): array
    {
        $data = [
            'id'              => $hw->id,
            'title'           => $hw->title,
            'task_type'       => $hw->task_type,
            'class'           => $hw->classModel?->name ?? null,
            'section'         => $hw->section?->name ?? null,
            'subject'         => $hw->subject?->name ?? null,
            'homework_date'   => $hw->homework_date,
            'submission_date' => $hw->submission_date,
            'max_marks'       => $hw->max_marks,
            'created_by'      => $hw->creator ? trim($hw->creator->name . ' ' . ($hw->creator->last_name ?? '')) : null,
        ];

        if ($full) {
            $data['description']   = $hw->description;
            $data['document_file'] = $hw->document_file ? url('storage/' . $hw->document_file) : null;
            $data['grading_mode']  = $hw->grading_mode;
            $data['weightage']     = $hw->weightage;
        }

        return $data;
    }
}
