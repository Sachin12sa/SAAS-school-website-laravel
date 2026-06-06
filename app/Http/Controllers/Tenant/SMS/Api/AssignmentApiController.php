<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HomeworkResource;
use App\Models\HomeworkModel;
use App\Models\HomeworkSubmitModel;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Assignment API Controller
 *
 * Assignments live in the same `homeworks` table as homework,
 * differentiated by `task_type = 'assignment'`.
 *
 * Assignment extras (required on create):
 *   - max_marks    (integer, min 0)
 *   - weightage    (numeric, 0–100 — % of final grade)
 *   - grading_mode (binary | points | rubric)
 */
class AssignmentApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/assignments
     * - Student: assignments for their class/section (includes submitted flag)
     * - Teacher: assignments they created
     * - Parent:  assignments for a child (requires ?student_id=)
     * - Admin:   filterable by class_id
     */
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = HomeworkModel::with(['classRoom', 'section', 'subject', 'createdBy'])
            ->where('task_type', 'assignment')
            ->where('is_delete', 0)
            ->orderByDesc('homework_date');

        if ((int) $user->user_type === 3) {
            $userId = (int) $user->id;
            $query->addSelect(
                DB::raw("(SELECT COUNT(*) FROM homework_submits WHERE homework_submits.homework_id = homeworks.id AND homework_submits.student_id = {$userId} LIMIT 1) as submitted")
            );
            $query->where('class_id', $user->class_id)
                  ->where(fn ($q) => $q->where('section_id', $user->section_id)->orWhereNull('section_id'));
        } elseif ((int) $user->user_type === 2) {
            $query->withCount('submissions as submitted_count');
            $query->where('created_by', $user->id);
        } elseif ((int) $user->user_type === 4) {
            $student = $this->childForParent($user, (int) $request->input('student_id'));
            if (! $student) {
                return $this->error('student_id is required and must belong to this parent.', 422);
            }

            $studentId = (int) $student->id;
            $query->addSelect(
                DB::raw("(SELECT COUNT(*) FROM homework_submits WHERE homework_submits.homework_id = homeworks.id AND homework_submits.student_id = {$studentId} LIMIT 1) as submitted")
            );
            $query->where('class_id', $student->class_id)
                  ->where(fn ($q) => $q->where('section_id', $student->section_id)->orWhereNull('section_id'));
        } elseif ((int) $user->user_type === 1) {
            $query->withCount('submissions as submitted_count');
            if ($request->filled('class_id')) {
                $query->where('class_id', $request->input('class_id'));
            }
        }

        if ($request->filled('from')) {
            $query->where('homework_date', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->where('homework_date', '<=', $request->input('to'));
        }

        $perPage     = min((int) $request->input('per_page', 15), 50);
        $assignments = $query->paginate($perPage);

        return $this->paginated($assignments->through(fn ($a) => new HomeworkResource($a)));
    }

    /**
     * POST /api/v1/assignments
     * Teacher or admin creates an assignment.
     * max_marks, weightage, grading_mode are all required.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        $validated = $request->validate([
            'title'           => 'required|string|max:255',
            'class_id'        => 'nullable|integer',
            'section_id'      => 'nullable|integer',
            'subject_id'      => 'nullable|integer',
            'description'     => 'nullable|string|max:5000',
            'homework_date'   => 'nullable|date',
            'submission_date' => 'required|date',
            'max_marks'       => 'required|integer|min:0',
            'weightage'       => 'required|numeric|min:0|max:100',
            'grading_mode'    => 'required|in:binary,points,rubric',
        ]);

        if ((int) $user->user_type === 2 && empty($validated['class_id'])) {
            $validated['class_id'] = $user->class_id ?? null;
        }

        if ((int) $user->user_type === 2 && ! $this->teacherCanManageClass($user, (int) ($validated['class_id'] ?? 0))) {
            return $this->error('You are not assigned to this class.', 403);
        }

        $assignment = HomeworkModel::create(array_merge($validated, [
            'tenant_id'     => tenant('id'),
            'created_by'    => $user->id,
            'task_type'     => 'assignment',
            'homework_date' => $validated['homework_date'] ?? now()->toDateString(),
            'is_delete'     => 0,
        ]));

        return $this->success(new HomeworkResource($assignment->load(['section', 'subject'])));
    }

    /**
     * GET /api/v1/assignments/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $assignment = HomeworkModel::with(['classRoom', 'section', 'subject', 'createdBy'])
            ->where('task_type', 'assignment')
            ->where('is_delete', 0)
            ->find($id);

        if (! $assignment) {
            return $this->error('Assignment not found.', 404);
        }

        if (! $this->canViewTask($request->user(), $assignment, (int) $request->input('student_id'))) {
            return $this->error('Not authorized.', 403);
        }

        return $this->success(new HomeworkResource($assignment));
    }

    /**
     * POST /api/v1/assignments/{id}/submit
     * Student submits an assignment.
     */
    public function submit(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ((int) $user->user_type !== 3) {
            return $this->error('Only students can submit assignments.', 403);
        }

        $assignment = HomeworkModel::where('task_type', 'assignment')
            ->where('is_delete', 0)
            ->find($id);

        if (! $assignment) {
            return $this->error('Assignment not found.', 404);
        }

        if (! $this->taskAppliesToStudent($assignment, $user)) {
            return $this->error('This assignment is not assigned to you.', 403);
        }

        $existing = HomeworkSubmitModel::where('homework_id', $id)
            ->where('student_id', $user->id)
            ->first();

        if ($existing) {
            return $this->error('You have already submitted this assignment.', 422);
        }

        $validated = $request->validate([
            'description' => 'nullable|string|max:5000',
        ]);

        $submission = HomeworkSubmitModel::create([
            'tenant_id'   => tenant('id'),
            'homework_id' => $id,
            'student_id'  => $user->id,
            'description' => $validated['description'] ?? null,
            'status'      => 'submitted',
        ]);

        return $this->success([
            'id'           => $submission->id,
            'homework_id'  => $submission->homework_id,
            'student_id'   => $submission->student_id,
            'description'  => $submission->description,
            'status'       => $submission->status,
            'submitted_at' => $submission->created_at?->toDateTimeString(),
        ]);
    }

    /**
     * GET /api/v1/assignments/{id}/submissions
     * Teacher or admin views all submissions for an assignment.
     */
    public function submissions(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        $assignment = HomeworkModel::where('task_type', 'assignment')
            ->where('is_delete', 0)
            ->find($id);

        if (! $assignment) {
            return $this->error('Assignment not found.', 404);
        }

        if (! $this->canManageTask($user, $assignment)) {
            return $this->error('Not authorized.', 403);
        }

        $submissions = HomeworkSubmitModel::with(['student', 'evaluatedBy'])
            ->where('homework_id', $id)
            ->orderByDesc('id')
            ->get()
            ->map(fn ($s) => [
                'id'           => $s->id,
                'student_name' => $s->student
                    ? trim($s->student->name . ' ' . ($s->student->last_name ?? ''))
                    : 'Student',
                'description'  => $s->description,
                'marks'        => $s->marks,
                'feedback'     => $s->feedback,
                'status'       => $s->status ?? 'submitted',
                'submitted_at' => $s->created_at?->toDateTimeString(),
                'evaluated_at' => $s->evaluated_at?->toDateTimeString(),
                'evaluated_by' => $s->evaluatedBy
                    ? trim($s->evaluatedBy->name . ' ' . ($s->evaluatedBy->last_name ?? ''))
                    : null,
            ]);

        return $this->success([
            'assignment'  => new HomeworkResource($assignment),
            'submissions' => $submissions,
            'total'       => $submissions->count(),
        ]);
    }

    /**
     * PUT /api/v1/assignments/{id}/submissions/{subId}/grade
     * Teacher or admin grades an assignment submission.
     */
    public function grade(Request $request, int $id, int $subId): JsonResponse
    {
        $user = $request->user();
        if (! in_array((int) $user->user_type, [1, 2])) {
            return $this->error('Not authorized.', 403);
        }

        $assignment = HomeworkModel::where('task_type', 'assignment')
            ->where('is_delete', 0)
            ->find($id);

        if (! $assignment) {
            return $this->error('Assignment not found.', 404);
        }

        if (! $this->canManageTask($user, $assignment)) {
            return $this->error('Not authorized.', 403);
        }

        $submission = HomeworkSubmitModel::where('homework_id', $id)->find($subId);
        if (! $submission) {
            return $this->error('Submission not found.', 404);
        }

        $validated = $request->validate([
            'marks'    => 'nullable|numeric|min:0',
            'feedback' => 'nullable|string|max:2000',
            'status'   => 'nullable|in:submitted,reviewed,graded',
        ]);

        $submission->update(array_merge($validated, [
            'evaluated_by' => $user->id,
            'evaluated_at' => now(),
            'status'       => $validated['status'] ?? 'graded',
        ]));

        return $this->success([
            'id'           => $submission->id,
            'marks'        => $submission->fresh()->marks,
            'feedback'     => $submission->fresh()->feedback,
            'status'       => $submission->fresh()->status,
            'evaluated_at' => $submission->fresh()->evaluated_at?->toDateTimeString(),
        ]);
    }

    private function canViewTask(User $user, HomeworkModel $task, int $studentId = 0): bool
    {
        return match ((int) $user->user_type) {
            1 => true,
            2 => $this->canManageTask($user, $task),
            3 => $this->taskAppliesToStudent($task, $user),
            4 => $studentId > 0
                ? (($student = $this->childForParent($user, $studentId)) && $this->taskAppliesToStudent($task, $student))
                : $user->students()->get()->contains(fn (User $student) => $this->taskAppliesToStudent($task, $student)),
            default => false,
        };
    }

    private function canManageTask(User $user, HomeworkModel $task): bool
    {
        if ((int) $user->user_type === 1) {
            return true;
        }

        return (int) $user->user_type === 2
            && ((int) $task->created_by === (int) $user->id || $this->teacherCanManageClass($user, (int) $task->class_id));
    }

    private function teacherCanManageClass(User $teacher, int $classId): bool
    {
        if ($classId <= 0) {
            return false;
        }

        return in_array($classId, $teacher->teacherScope()->assignedClassIds(), true);
    }

    private function taskAppliesToStudent(HomeworkModel $task, User $student): bool
    {
        return (int) $student->user_type === 3
            && (int) $task->class_id === (int) $student->class_id
            && (! $task->section_id || (int) $task->section_id === (int) $student->section_id);
    }

    private function childForParent(User $parent, int $studentId): ?User
    {
        if ((int) $parent->user_type !== 4 || $studentId <= 0) {
            return null;
        }

        return User::query()
            ->where('id', $studentId)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->where(fn ($query) => $query
                ->where('parent_id', $parent->id)
                ->orWhereHas('parents', fn ($parents) => $parents->where('users.id', $parent->id)))
            ->first();
    }
}
