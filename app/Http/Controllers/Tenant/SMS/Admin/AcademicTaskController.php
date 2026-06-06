<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssignClassTeacherModel;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\HomeworkModel;
use App\Models\HomeworkSubmitModel;
use App\Models\Subject;
use App\Models\User;
use App\Services\Notifications\SchoolNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AcademicTaskController extends Controller
{
    private array $types = ['homework', 'assignment'];

    public function index(Request $request, string $type)
    {
        $type = $this->normalizeType($type);

        return view('tenant.sms.admin.tasks.index', [
            'tasks' => $this->taskQuery($type, $request)->paginate(15)->withQueryString(),
            'type' => $type,
            'meta' => $this->meta($type),
            'header_title' => $this->meta($type)['plural'],
        ]);
    }

    public function create(string $type)
    {
        $type = $this->normalizeType($type);

        return view('tenant.sms.admin.tasks.form', $this->formPayload($type, new HomeworkModel));
    }

    public function sectionsByClass(Request $request)
    {
        $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
        ]);

        return response()->json(
            ClassSectionModel::getSectionsByClass((int) $request->class_id)
                ->map(fn ($section) => [
                    'id' => $section->id,
                    'name' => $section->name,
                ])
                ->values()
        );
    }

    public function subjectsByClassSection(Request $request)
    {
        $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('tenant_id', tenant('id'))],
            'section_id' => ['nullable', 'integer', Rule::exists('class_sections', 'id')->where('tenant_id', tenant('id'))],
        ]);

        $sectionId = $request->filled('section_id') ? (int) $request->section_id : null;

        $subjects = ClassSubjectModel::query()
            ->select('subjects.id', 'subjects.name')
            ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
            ->where('class_subjects.class_id', (int) $request->class_id)
            ->where('class_subjects.is_delete', 0)
            ->where('class_subjects.status', 0)
            ->where('subjects.is_delete', 0)
            ->where('subjects.status', 0)
            ->when(
                $sectionId,
                fn ($query) => $query->where(fn ($inner) => $inner
                    ->where('class_subjects.section_id', $sectionId)
                    ->orWhereNull('class_subjects.section_id')),
                fn ($query) => $query
            )
            ->distinct()
            ->orderBy('subjects.name')
            ->get();

        return response()->json($subjects);
    }

    public function store(Request $request, string $type)
    {
        $type = $this->normalizeType($type);
        $data = $this->validatedTask($request, $type);
        $file = $this->uploadTaskFile($request, $data);
        $sections = $request->input('section_ids', []);
        $sections = is_array($sections) ? array_filter($sections) : [];
        $createdTasks = collect();

        if (empty($sections) || in_array('all', $sections, true)) {
            $createdTasks->push($this->saveTask($data, $type, null, $file));
        } else {
            foreach ($sections as $sectionId) {
                $createdTasks->push($this->saveTask($data, $type, (int) $sectionId, $file));
            }
        }

        $this->notifyCreatedTasks($createdTasks, $type);

        return redirect($this->adminUrl($type))->with('success', $this->meta($type)['single'] . ' created successfully.');
    }

    public function edit(string $type, HomeworkModel $task)
    {
        $type = $this->normalizeType($type);
        $this->guardType($task, $type);

        return view('tenant.sms.admin.tasks.form', $this->formPayload($type, $task));
    }

    public function update(Request $request, string $type, HomeworkModel $task)
    {
        $type = $this->normalizeType($type);
        $this->guardType($task, $type);

        $data = $this->validatedTask($request, $type);
        $task->fill($this->taskAttributes($data, $type));
        $task->section_id = $request->input('section_id') ?: null;

        if ($request->hasFile('document_file')) {
            $this->deleteTaskFile($task->document_file);
            $task->document_file = $this->uploadTaskFile($request, $data);
        }

        $task->save();

        return redirect($this->adminUrl($type))->with('success', $this->meta($type)['single'] . ' updated successfully.');
    }

    public function destroy(string $type, HomeworkModel $task)
    {
        $type = $this->normalizeType($type);
        $this->guardType($task, $type);

        $task->is_delete = 1;
        $task->save();

        return back()->with('success', $this->meta($type)['single'] . ' deleted successfully.');
    }

    public function submissions(Request $request, string $type, ?HomeworkModel $task = null)
    {
        $type = $this->normalizeType($type);
        if ($task) {
            $this->guardType($task, $type);
            if ($type === 'homework') {
                $this->syncHomeworkChecklist($task);
            }
        }

        $submissions = HomeworkSubmitModel::query()
            ->select(
                'homework_submits.*',
                'homeworks.title',
                'homeworks.homework_date',
                'homeworks.submission_date',
                'homeworks.max_marks',
                'classes.name as class_name',
                'subjects.name as subject_name',
                'users.name as student_name',
                'users.last_name as student_last_name'
            )
            ->join('homeworks', 'homeworks.id', '=', 'homework_submits.homework_id')
            ->join('users', 'users.id', '=', 'homework_submits.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'homeworks.class_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'homeworks.subject_id')
            ->where('homeworks.task_type', $type)
            ->where('homeworks.is_delete', 0)
            ->when($task, fn ($query) => $query->where('homework_submits.homework_id', $task->id))
            ->when($request->filled('student_name'), function ($query) use ($request) {
                $search = $request->student_name;
                $query->where(fn ($inner) => $inner
                    ->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.last_name', 'like', "%{$search}%"));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('homework_submits.status', $request->status))
            ->orderByDesc('homework_submits.id')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.sms.admin.tasks.submissions', [
            'submissions' => $submissions,
            'task' => $task,
            'type' => $type,
            'meta' => $this->meta($type),
            'header_title' => $this->meta($type)['single'] . ' Submissions',
        ]);
    }

    public function evaluate(Request $request, string $type, HomeworkSubmitModel $submission)
    {
        $type = $this->normalizeType($type);
        $task = HomeworkModel::findOrFail($submission->homework_id);
        $this->guardType($task, $type);

        if ($type === 'homework') {
            $data = $request->validate([
                'status' => ['required', Rule::in(['pending', 'completed', 'incomplete'])],
                'feedback' => ['nullable', 'string', 'max:2000'],
            ]);

            $submission->marks = null;
            $submission->feedback = $data['feedback'] ?? null;
            $submission->status = $data['status'];
            $submission->evaluated_by = Auth::id();
            $submission->evaluated_at = now();
            $submission->save();

            return back()->with('success', 'Homework checklist updated.');
        }

        $max = max(0, (float) ($task->max_marks ?? 0));
        $data = $request->validate([
            'marks' => ['nullable', 'numeric', 'min:0', $max > 0 ? 'max:' . $max : 'max:999999'],
            'feedback' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['submitted', 'reviewed', 'accepted', 'needs_revision'])],
        ]);

        $submission->marks = $data['marks'] ?? null;
        $submission->feedback = $data['feedback'] ?? null;
        $submission->status = $data['status'];
        $submission->evaluated_by = Auth::id();
        $submission->evaluated_at = now();
        $submission->save();

        return back()->with('success', 'Submission feedback saved.');
    }

    public function bulkCheckHomework(Request $request, HomeworkModel $task)
    {
        $this->guardType($task, 'homework');
        $data = $request->validate([
            'status' => ['required', Rule::in(['completed', 'incomplete'])],
        ]);

        $this->syncHomeworkChecklist($task);

        HomeworkSubmitModel::where('homework_id', $task->id)->update([
            'status' => $data['status'],
            'evaluated_by' => Auth::id(),
            'evaluated_at' => now(),
            'marks' => null,
        ]);

        return back()->with('success', 'All homework entries marked ' . $data['status'] . '.');
    }

    public function studentIndex(Request $request, string $type)
    {
        $type = $this->normalizeType($type);
        $student = Auth::user();

        $tasks = $this->studentTaskQuery($type, $student)
            ->when($type === 'assignment', fn ($query) => $query
                ->whereNotIn('homeworks.id', fn ($subQuery) => $subQuery
                    ->select('homework_id')
                    ->from('homework_submits')
                    ->where('student_id', $student->id)))
            ->when($request->filled('subject_name'), fn ($query) => $query->where('subjects.name', 'like', '%' . $request->subject_name . '%'))
            ->when($request->filled('submission_date'), fn ($query) => $query->whereDate('homeworks.submission_date', $request->submission_date))
            ->orderBy('homeworks.submission_date')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.sms.student.tasks.index', [
            'tasks' => $tasks,
            'type' => $type,
            'meta' => $this->meta($type),
            'header_title' => 'My ' . $this->meta($type)['plural'],
        ]);
    }

    public function studentSubmitForm(string $type, HomeworkModel $task)
    {
        $type = $this->normalizeType($type);
        $this->guardStudentTask($task, $type);

        return view('tenant.sms.student.tasks.submit', [
            'task' => $this->taskWithNames($task->id),
            'submission' => HomeworkSubmitModel::where('homework_id', $task->id)->where('student_id', Auth::id())->first(),
            'type' => $type,
            'meta' => $this->meta($type),
            'header_title' => 'Submit ' . $this->meta($type)['single'],
        ]);
    }

    public function studentSubmit(Request $request, string $type, HomeworkModel $task)
    {
        $type = $this->normalizeType($type);
        $this->guardStudentTask($task, $type);

        if (Carbon::now()->gt(Carbon::parse($task->submission_date)->endOfDay())) {
            return back()->with('error', 'The deadline has passed. This submission can no longer be changed.');
        }

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
            'document_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,zip', 'max:10240'],
        ]);

        $submission = HomeworkSubmitModel::firstOrNew([
            'homework_id' => $task->id,
            'student_id' => Auth::id(),
        ]);
        $submission->description = $data['message'] ?? null;
        $submission->status = 'submitted';

        if ($request->hasFile('document_file')) {
            $this->deleteTaskFile($submission->document_file);
            $submission->document_file = $this->uploadSubmissionFile($request, $task);
        }

        $submission->save();

        return redirect($this->studentSubmittedUrl($type))->with('success', $this->meta($type)['single'] . ' submitted successfully.');
    }

    public function studentSubmitted(Request $request, string $type)
    {
        $type = $this->normalizeType($type);

        $submissions = HomeworkSubmitModel::query()
            ->select(
                'homework_submits.*',
                'homeworks.title',
                'homeworks.homework_date',
                'homeworks.submission_date',
                'homeworks.max_marks',
                'classes.name as class_name',
                'subjects.name as subject_name',
                'users.name as created_by_name'
            )
            ->join('homeworks', 'homeworks.id', '=', 'homework_submits.homework_id')
            ->leftJoin('users', 'users.id', '=', 'homeworks.created_by')
            ->leftJoin('classes', 'classes.id', '=', 'homeworks.class_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'homeworks.subject_id')
            ->where('homework_submits.student_id', Auth::id())
            ->where('homeworks.task_type', $type)
            ->where('homeworks.is_delete', 0)
            ->when($request->filled('subject_name'), fn ($query) => $query->where('subjects.name', 'like', '%' . $request->subject_name . '%'))
            ->orderByDesc('homework_submits.id')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.sms.student.tasks.submitted', [
            'submissions' => $submissions,
            'type' => $type,
            'meta' => $this->meta($type),
            'header_title' => 'Submitted ' . $this->meta($type)['plural'],
        ]);
    }

    public function parentIndex(Request $request, string $type, User $student)
    {
        $type = $this->normalizeType($type);
        $this->guardParentStudent($student);

        $tasks = $this->studentTaskQuery($type, $student)
            ->when($request->filled('subject_name'), fn ($query) => $query->where('subjects.name', 'like', '%' . $request->subject_name . '%'))
            ->orderBy('homeworks.submission_date')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.sms.parent.tasks.index', [
            'tasks' => $tasks,
            'student' => $student,
            'type' => $type,
            'meta' => $this->meta($type),
            'header_title' => $student->name . ' ' . $this->meta($type)['plural'],
        ]);
    }

    public function parentSubmitted(Request $request, string $type, User $student)
    {
        $type = $this->normalizeType($type);
        $this->guardParentStudent($student);

        $submissions = HomeworkSubmitModel::query()
            ->select(
                'homework_submits.*',
                'homeworks.title',
                'homeworks.homework_date',
                'homeworks.submission_date',
                'homeworks.max_marks',
                'classes.name as class_name',
                'subjects.name as subject_name'
            )
            ->join('homeworks', 'homeworks.id', '=', 'homework_submits.homework_id')
            ->leftJoin('classes', 'classes.id', '=', 'homeworks.class_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'homeworks.subject_id')
            ->where('homework_submits.student_id', $student->id)
            ->where('homeworks.task_type', $type)
            ->where('homeworks.is_delete', 0)
            ->orderByDesc('homework_submits.id')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.sms.parent.tasks.submitted', [
            'submissions' => $submissions,
            'student' => $student,
            'type' => $type,
            'meta' => $this->meta($type),
            'header_title' => $student->name . ' Submitted ' . $this->meta($type)['plural'],
        ]);
    }

    private function taskQuery(string $type, Request $request)
    {
        $query = HomeworkModel::query()
            ->select(
                'homeworks.*',
                'classes.name as class_name',
                'class_sections.name as class_section_name',
                'subjects.name as subject_name',
                'users.name as created_by_name',
                'users.last_name as created_by_last_name'
            )
            ->leftJoin('classes', 'classes.id', '=', 'homeworks.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'homeworks.section_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'homeworks.subject_id')
            ->leftJoin('users', 'users.id', '=', 'homeworks.created_by')
            ->where('homeworks.task_type', $type)
            ->where('homeworks.is_delete', 0);

        if ((int) Auth::user()->user_type === 2) {
            $classIds = AssignClassTeacherModel::where('teacher_id', Auth::id())->pluck('class_id')->unique()->values();
            if ($classIds->isNotEmpty()) {
                $query->whereIn('homeworks.class_id', $classIds);
            }
        }

        return $query
            ->when($request->filled('class_name'), fn ($q) => $q->where('classes.name', 'like', '%' . $request->class_name . '%'))
            ->when($request->filled('subject_name'), fn ($q) => $q->where('subjects.name', 'like', '%' . $request->subject_name . '%'))
            ->when($request->filled('homework_date'), fn ($q) => $q->whereDate('homeworks.homework_date', $request->homework_date))
            ->when($request->filled('submission_date'), fn ($q) => $q->whereDate('homeworks.submission_date', $request->submission_date))
            ->orderByDesc('homeworks.id');
    }

    private function studentTaskQuery(string $type, User $student)
    {
        return HomeworkModel::query()
            ->select(
                'homeworks.*',
                'classes.name as class_name',
                'class_sections.name as class_section_name',
                'subjects.name as subject_name',
                'users.name as created_by_name'
            )
            ->leftJoin('classes', 'classes.id', '=', 'homeworks.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'homeworks.section_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'homeworks.subject_id')
            ->leftJoin('users', 'users.id', '=', 'homeworks.created_by')
            ->where('homeworks.task_type', $type)
            ->where('homeworks.is_delete', 0)
            ->where('homeworks.class_id', $student->class_id)
            ->where(fn ($query) => $query
                ->whereNull('homeworks.section_id')
                ->orWhere('homeworks.section_id', $student->section_id));
    }

    private function taskWithNames(int $id)
    {
        return HomeworkModel::query()
            ->select('homeworks.*', 'classes.name as class_name', 'subjects.name as subject_name', 'users.name as created_by_name')
            ->leftJoin('classes', 'classes.id', '=', 'homeworks.class_id')
            ->leftJoin('subjects', 'subjects.id', '=', 'homeworks.subject_id')
            ->leftJoin('users', 'users.id', '=', 'homeworks.created_by')
            ->where('homeworks.id', $id)
            ->firstOrFail();
    }

    private function formPayload(string $type, HomeworkModel $task): array
    {
        return [
            'task' => $task,
            'classes' => ClassModel::getClass(),
            'sections' => $task->class_id ? ClassSectionModel::getSectionsByClass((int) $task->class_id) : collect(),
            'subjects' => $task->class_id
                ? $this->subjectsForClassSection((int) $task->class_id, $task->section_id ? (int) $task->section_id : null)
                : collect(),
            'type' => $type,
            'meta' => $this->meta($type),
            'header_title' => ($task->exists ? 'Edit ' : 'Create ') . $this->meta($type)['single'],
        ];
    }

    private function subjectsForClassSection(int $classId, ?int $sectionId = null)
    {
        return ClassSubjectModel::query()
            ->select('subjects.id', 'subjects.name')
            ->join('subjects', 'subjects.id', '=', 'class_subjects.subject_id')
            ->where('class_subjects.class_id', $classId)
            ->where('class_subjects.is_delete', 0)
            ->where('class_subjects.status', 0)
            ->where('subjects.is_delete', 0)
            ->where('subjects.status', 0)
            ->when($sectionId, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('class_subjects.section_id', $sectionId)
                ->orWhereNull('class_subjects.section_id')))
            ->distinct()
            ->orderBy('subjects.name')
            ->get();
    }

    private function validatedTask(Request $request, string $type): array
    {
        return $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:class_sections,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'homework_date' => ['required', 'date'],
            'submission_date' => ['required', 'date', 'after_or_equal:homework_date'],
            'max_marks' => [$type === 'assignment' ? 'required' : 'nullable', 'integer', 'min:0', 'max:1000'],
            'weightage' => [$type === 'assignment' ? 'required' : 'nullable', 'numeric', 'min:0', 'max:100'],
            'grading_mode' => [$type === 'assignment' ? 'required' : 'nullable', Rule::in(['binary', 'points', 'rubric'])],
            'message' => ['required', 'string'],
            'document_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,ppt,pptx,zip', 'max:10240'],
        ]);
    }

    private function saveTask(array $data, string $type, ?int $sectionId, ?string $file): HomeworkModel
    {
        $task = new HomeworkModel;
        $task->fill($this->taskAttributes($data, $type));
        $task->section_id = $sectionId;
        $task->document_file = $file;
        $task->created_by = Auth::id();
        if (tenancy()->initialized && empty($task->tenant_id)) {
            $task->tenant_id = tenant('id');
        }
        $task->save();

        return $task;
    }

    private function notifyCreatedTasks($tasks, string $type): void
    {
        $meta     = $this->meta($type);
        $service  = app(SchoolNotificationService::class);
        $category = $type === 'assignment' ? 'assignment' : 'homework';
        $tone     = $type === 'assignment' ? 'fee' : 'success';
        $subdomain = ['subdomain' => tenant('subdomain') ?? tenant('id')];

        // ── Notify admins once (aggregated across all tasks) ─────────────────
        $admins = User::where('user_type', 1)->where('is_delete', 0)->get();
        if ($admins->isNotEmpty()) {
            $firstTask  = $tasks->first();
            $className  = $firstTask?->class_id
                ? (ClassModel::find($firstTask->class_id)?->name ?? 'a class')
                : 'a class';
            $adminUrl   = $type === 'assignment'
                ? route('admin.assignments.index', $subdomain)
                : route('admin.homework.index',    $subdomain);
            $adminIcon  = $type === 'assignment' ? 'bi-pencil-square' : 'bi-book-fill';
            $adminTitle = $type === 'assignment'
                ? '📝 New Assignment in ' . $className
                : '📚 New Homework in '   . $className;
            $adminBody  = $tasks->count() > 1
                ? $tasks->count() . ' ' . $meta['plural'] . ' assigned'
                : Str::limit(strip_tags($firstTask?->description ?? ''), 100);

            $service->alert(
                recipients: $admins,
                category:   $category,
                title:      $adminTitle,
                body:       $adminBody,
                url:        $adminUrl,
                icon:       $adminIcon,
                tone:       $tone,
            );
        }

        foreach ($tasks as $task) {
            $students = User::query()
                ->where('user_type', 3)
                ->where('is_delete', 0)
                ->where('class_id', $task->class_id)
                ->when($task->section_id, fn ($query) => $query->where('section_id', $task->section_id))
                ->get();

            if ($students->isEmpty()) {
                continue;
            }

            $due = $task->submission_date
                ? Carbon::parse($task->submission_date)->format('M d, Y')
                : null;

            $title      = $meta['single'] . ': ' . $task->title;
            $body       = trim(($due ? 'Due ' . $due . '. ' : '') . Str::limit(strip_tags($task->description), 110));
            $studentUrl = $type === 'assignment' ? route('student.assignments.index') : route('student.homework.index');

            $students->chunk(100)->each(function ($chunk) use ($service, $category, $title, $body, $studentUrl, $meta, $tone) {
                $service->alert(
                    recipients: $chunk,
                    category:   $category,
                    title:      $title,
                    body:       $body,
                    url:        $studentUrl,
                    icon:       $meta['icon'],
                    tone:       $tone,
                );
            });

            $studentIds     = $students->pluck('id');
            $parentIds      = $students->pluck('parent_id')->filter();
            $pivotParentIds = DB::table('student_parent')
                ->whereIn('student_id', $studentIds)
                ->pluck('parent_id');

            $parents = User::query()
                ->where('user_type', 4)
                ->where('is_delete', 0)
                ->whereIn('id', $parentIds->merge($pivotParentIds)->unique()->values())
                ->get();

            foreach ($parents as $parent) {
                $student = $students->first(fn ($item) =>
                    (int) $item->parent_id === (int) $parent->id ||
                    DB::table('student_parent')
                        ->where('parent_id', $parent->id)
                        ->where('student_id', $item->id)
                        ->exists()
                );

                $parentUrl = $type === 'assignment'
                    ? route('parent.assignments.index', $student?->id ?? $students->first()->id)
                    : route('parent.homework.index',    $student?->id ?? $students->first()->id);

                $service->alert(
                    recipients: $parent,
                    category:   $category,
                    title:      $title,
                    body:       $body,
                    url:        $parentUrl,
                    icon:       $meta['icon'],
                    tone:       $tone,
                );
            }
        }
    }

    private function taskAttributes(array $data, string $type): array
    {
        return [
            'task_type' => $type,
            'title' => $data['title'] ?: $this->meta($type)['single'],
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
            'homework_date' => $data['homework_date'],
            'submission_date' => $data['submission_date'],
            'max_marks' => $type === 'assignment' ? ($data['max_marks'] ?? 100) : 0,
            'weightage' => $type === 'assignment' ? ($data['weightage'] ?? 15) : 0,
            'grading_mode' => $type === 'assignment' ? ($data['grading_mode'] ?? 'points') : 'binary',
            'description' => trim($data['message']),
        ];
    }

    private function syncHomeworkChecklist(HomeworkModel $task): void
    {
        $students = User::query()
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->where('class_id', $task->class_id)
            ->when($task->section_id, fn ($query) => $query->where('section_id', $task->section_id))
            ->pluck('id');

        foreach ($students as $studentId) {
            HomeworkSubmitModel::firstOrCreate(
                [
                    'homework_id' => $task->id,
                    'student_id' => $studentId,
                ],
                ['status' => 'pending']
            );
        }
    }

    private function uploadTaskFile(Request $request, array $data): ?string
    {
        if (! $request->hasFile('document_file')) {
            return null;
        }

        $className = ClassModel::find($data['class_id'])?->name ?? 'class';
        $subjectName = Subject::find($data['subject_id'])?->name ?? 'subject';

        return $this->moveUploadedFile($request, Str::slug($subjectName) . '-' . Str::slug($className));
    }

    private function uploadSubmissionFile(Request $request, HomeworkModel $task): string
    {
        $subject = Subject::find($task->subject_id)?->name ?? 'subject';
        return $this->moveUploadedFile($request, Str::slug(Auth::user()->name) . '-' . Str::slug($subject));
    }

    private function moveUploadedFile(Request $request, string $prefix): string
    {
        $file = $request->file('document_file');
        $filename = $prefix . '-' . now()->format('Ymd') . '-' . Str::random(6) . '.' . $file->getClientOriginalExtension();
        if (! is_dir(public_path('upload/homework'))) {
            mkdir(public_path('upload/homework'), 0755, true);
        }
        $file->move(public_path('upload/homework'), $filename);

        return $filename;
    }

    private function deleteTaskFile(?string $filename): void
    {
        if ($filename && file_exists(public_path('upload/homework/' . $filename))) {
            @unlink(public_path('upload/homework/' . $filename));
        }
    }

    private function guardType(HomeworkModel $task, string $type): void
    {
        abort_if((string) $task->task_type !== $type || (int) $task->is_delete === 1, 404);
    }

    private function guardStudentTask(HomeworkModel $task, string $type): void
    {
        $this->guardType($task, $type);
        $student = Auth::user();
        abort_if((int) $task->class_id !== (int) $student->class_id, 403);
        abort_if($task->section_id && (int) $task->section_id !== (int) $student->section_id, 403);
    }

    private function guardParentStudent(User $student): void
    {
        abort_if((int) $student->user_type !== 3, 404);
        $linkedByPivot = Auth::user()->students()->where('users.id', $student->id)->exists();
        $linkedByColumn = (int) $student->parent_id === (int) Auth::id();
        abort_if(! $linkedByPivot && ! $linkedByColumn, 403);
    }

    private function normalizeType(string $type): string
    {
        abort_unless(in_array($type, $this->types, true), 404);

        return $type;
    }

    private function adminUrl(string $type): string
    {
        return $type === 'assignment' ? url('admin/assignments') : url('admin/homework/homework');
    }

    private function studentSubmittedUrl(string $type): string
    {
        return $type === 'assignment' ? url('student/my_submitted_assignments') : url('student/my_submitted_homework');
    }

    private function meta(string $type): array
    {
        return $type === 'assignment'
            ? [
                'single' => 'Assignment',
                'plural' => 'Assignments',
                'icon' => 'bi-clipboard2-data-fill',
                'accent' => '#0d9488',
                'student_list' => url('student/my_assignments'),
                'student_submitted' => url('student/my_submitted_assignments'),
            ]
            : [
                'single' => 'Homework',
                'plural' => 'Homework',
                'icon' => 'bi-journal-check',
                'accent' => '#22c55e',
                'student_list' => url('student/my_homework'),
                'student_submitted' => url('student/my_submitted_homework'),
            ];
    }
}
