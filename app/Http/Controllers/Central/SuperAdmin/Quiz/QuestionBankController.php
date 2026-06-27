<?php

namespace App\Http\Controllers\Central\SuperAdmin\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Quiz\QuizChapter;
use App\Models\Quiz\QuizEvent;
use App\Models\Quiz\QuizQuestion;
use App\Models\Quiz\QuizTopic;
use App\Services\Quiz\QuizGradeService;
use App\Services\Quiz\QuizSubjectCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class QuestionBankController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = QuizQuestion::withoutGlobalScope('tenant')
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->integer('class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('chapter_id'), fn ($q) => $q->where('chapter_id', $request->integer('chapter_id')))
            ->when($request->filled('topic_id'), fn ($q) => $q->where('topic_id', $request->integer('topic_id')))
            ->when($request->filled('difficulty_min'), fn ($q) => $q->where('difficulty_score', '>=', $request->integer('difficulty_min')))
            ->when($request->filled('difficulty_max'), fn ($q) => $q->where('difficulty_score', '<=', $request->integer('difficulty_max')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('visibility'), fn ($q) => $q->where('visibility', $request->string('visibility')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($inner) => $inner
                    ->where('question_text', 'like', $term)
                    ->orWhere('explanation', 'like', $term));
            });

        $questions = (clone $baseQuery)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $classStats = QuizQuestion::withoutGlobalScope('tenant')
            ->select('class_id')
            ->selectRaw('COUNT(*) as total_questions')
            ->selectRaw("SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_questions")
            ->selectRaw('AVG(difficulty_score) as average_difficulty')
            ->groupBy('class_id')
            ->orderBy('class_id')
            ->get();

        $groupedQuestions = $questions->getCollection()->groupBy('class_id');

        $selectors = $this->selectorData();

        $subjectLabels = app(QuizSubjectCatalogService::class);

        return view('central.superadmin.quiz.questions.index', compact('questions', 'classStats', 'groupedQuestions', 'selectors', 'subjectLabels'));
    }

    public function create()
    {
        return view('central.superadmin.quiz.questions.create', [
            'selectors' => $this->selectorData(),
        ]);
    }

    public function import()
    {
        return view('central.superadmin.quiz.questions.import', [
            'selectors' => $this->selectorData(),
        ]);
    }

    public function activity(Request $request)
    {
        $events = QuizEvent::withoutGlobalScope('tenant')
            ->where('event_type', 'like', 'question.%')
            ->when($request->filled('event_type'), fn ($q) => $q->where('event_type', $request->string('event_type')))
            ->when($request->filled('class_id'), fn ($q) => $q->where('payload_json->class_id', $request->integer('class_id')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $eventTypes = QuizEvent::withoutGlobalScope('tenant')
            ->where('event_type', 'like', 'question.%')
            ->select('event_type')
            ->distinct()
            ->orderBy('event_type')
            ->pluck('event_type');

        return view('central.superadmin.quiz.questions.activity', compact('events', 'eventTypes'));
    }

    public function reviewQueue(Request $request)
    {
        $questions = QuizQuestion::withoutGlobalScope('tenant')
            ->whereIn('status', ['draft', 'review'])
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->integer('class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('difficulty_min'), fn ($q) => $q->where('difficulty_score', '>=', $request->integer('difficulty_min')))
            ->when($request->filled('difficulty_max'), fn ($q) => $q->where('difficulty_score', '<=', $request->integer('difficulty_max')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($inner) => $inner
                    ->where('question_text', 'like', $term)
                    ->orWhere('explanation', 'like', $term));
            })
            ->orderByRaw("CASE WHEN status = 'review' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('central.superadmin.quiz.questions.review', [
            'questions' => $questions,
            'selectors' => $this->selectorData(),
        ]);
    }

    public function downloadTemplate()
    {
        $headers = [
            'class_id', 'subject_id', 'chapter_id', 'chapter_name', 'topic_id', 'topic_name', 'difficulty_score',
            'question_text', 'option_a', 'option_b', 'option_c', 'option_d',
            'correct_answer', 'explanation', 'hint', 'estimated_time', 'language', 'status',
            'question_image_url', 'question_image_alt',
        ];

        $sample = [
            '10', '2', '1', 'Motion and Force', '5', 'Newton Laws', '6',
            'What is the SI unit of force?', 'Joule', 'Newton', 'Watt', 'Pascal',
            'B', 'Force is measured in Newton.', '', '60', 'en', 'published',
            'https://example.com/force-diagram.png', 'Force diagram',
        ];

        $callback = function () use ($headers, $sample) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            fputcsv($handle, $sample);
            fclose($handle);
        };

        return response()->streamDownload($callback, 'quiz-question-import-template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function importStore(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:20480'],
            'default_status' => ['required', Rule::in(['draft', 'review', 'published'])],
        ]);

        [$created, $errors, $summary] = $this->importCsv($data['file']->getRealPath(), $data['default_status']);

        $this->logQuestionEvent('question.imported', array_merge($summary, [
            'created_count' => $created,
            'skipped_count' => count($errors),
            'default_status' => $data['default_status'],
            'file_name' => $data['file']->getClientOriginalName(),
            'errors' => array_slice($errors, 0, 25),
        ]));

        return back()
            ->with('success', "{$created} questions imported.")
            ->with('import_errors', $errors);
    }

    public function store(Request $request)
    {
        $data = $this->validateQuestion($request);
        $image = $this->questionImagePayload($request);

        $options = collect($data['options'])
            ->filter(fn ($text) => filled($text))
            ->map(fn ($text, $key) => ['key' => strtoupper((string) $key), 'text' => $text])
            ->values()
            ->all();

        $question = QuizQuestion::withoutGlobalScope('tenant')->create([
            'tenant_id' => null,
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
            'chapter_id' => $data['chapter_id'] ?? null,
            'topic_id' => $data['topic_id'] ?? null,
            'difficulty_score' => $data['difficulty_score'],
            'question_type' => $data['question_type'] ?? 'mcq',
            'question_text' => $data['question_text'],
            'question_image_path' => $image['question_image_path'],
            'question_image_url' => $image['question_image_url'],
            'question_image_alt' => $image['question_image_alt'],
            'options_json' => $options,
            'correct_answer_json' => ['answer' => $data['correct_answer']],
            'explanation' => $data['explanation'] ?? null,
            'hint' => $data['hint'] ?? null,
            'estimated_time' => $data['estimated_time'] ?? 60,
            'points' => $data['points'] ?? 1,
            'language' => $data['language'] ?? 'en',
            'status' => $data['status'] ?? 'published',
            'visibility' => 'global',
            'created_by' => Auth::id(),
            'approved_by' => ($data['status'] ?? 'published') === 'published' ? Auth::id() : null,
            'approved_at' => ($data['status'] ?? 'published') === 'published' ? now() : null,
        ]);

        $this->logQuestionEvent('question.created', $this->questionSnapshot($question));

        return redirect()->route('superadmin.quiz.questions.index')->with('success', 'Question added to the global quiz bank.');
    }

    public function edit(QuizQuestion $question)
    {
        return view('central.superadmin.quiz.questions.edit', [
            'question' => $question,
            'selectors' => $this->selectorData(),
        ]);
    }

    public function update(Request $request, QuizQuestion $question)
    {
        $data = $this->validateQuestion($request);
        $before = $this->questionSnapshot($question);
        $image = $this->questionImagePayload($request, $question);

        $options = collect($data['options'])
            ->filter(fn ($text) => filled($text))
            ->map(fn ($text, $key) => ['key' => strtoupper((string) $key), 'text' => $text])
            ->values()
            ->all();

        $question->update([
            'class_id' => $data['class_id'],
            'subject_id' => $data['subject_id'],
            'chapter_id' => $data['chapter_id'] ?? null,
            'topic_id' => $data['topic_id'] ?? null,
            'difficulty_score' => $data['difficulty_score'],
            'question_type' => $data['question_type'] ?? 'mcq',
            'question_text' => $data['question_text'],
            'question_image_path' => $image['question_image_path'],
            'question_image_url' => $image['question_image_url'],
            'question_image_alt' => $image['question_image_alt'],
            'options_json' => $options,
            'correct_answer_json' => ['answer' => $data['correct_answer']],
            'explanation' => $data['explanation'] ?? null,
            'hint' => $data['hint'] ?? null,
            'estimated_time' => $data['estimated_time'] ?? 60,
            'points' => $data['points'] ?? 1,
            'language' => $data['language'] ?? 'en',
            'status' => $data['status'] ?? $question->status,
            'approved_by' => ($data['status'] ?? $question->status) === 'published' ? Auth::id() : $question->approved_by,
            'approved_at' => ($data['status'] ?? $question->status) === 'published' ? now() : $question->approved_at,
        ]);

        $question->refresh();
        $this->logQuestionEvent('question.updated', [
            'before' => $before,
            'after' => $this->questionSnapshot($question),
        ]);

        return redirect()->route('superadmin.quiz.questions.index', ['class_id' => $question->class_id])
            ->with('success', 'Question updated.');
    }

    public function destroy(QuizQuestion $question)
    {
        $snapshot = $this->questionSnapshot($question);
        $this->deleteLocalQuestionImage($question);
        $question->delete();
        $this->logQuestionEvent('question.deleted', $snapshot);

        return redirect()->route('superadmin.quiz.questions.index')->with('success', 'Question deleted.');
    }

    public function updateStatus(Request $request, QuizQuestion $question)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['draft', 'review', 'published', 'archived'])],
        ]);

        $payload = ['status' => $data['status']];

        if ($data['status'] === 'published') {
            $payload['approved_by'] = Auth::id();
            $payload['approved_at'] = now();
        }

        $previousStatus = $question->status;
        $question->update($payload);
        $question->refresh();

        $this->logQuestionEvent('question.status_changed', array_merge($this->questionSnapshot($question), [
            'previous_status' => $previousStatus,
            'new_status' => $question->status,
        ]));

        return back()->with('success', 'Question status updated.');
    }

    public function reviewAction(Request $request, QuizQuestion $question)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'needs_review', 'archive'])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $previousStatus = $question->status;
        $status = [
            'approve' => 'published',
            'needs_review' => 'review',
            'archive' => 'archived',
        ][$data['action']];

        $payload = [
            'status' => $status,
        ];

        if ($status === 'published') {
            $payload['approved_by'] = Auth::id();
            $payload['approved_at'] = now();
        }

        $question->update($payload);
        $question->refresh();

        $this->logQuestionEvent('question.reviewed', array_merge($this->questionSnapshot($question), [
            'action' => $data['action'],
            'previous_status' => $previousStatus,
            'new_status' => $question->status,
            'review_note' => $data['review_note'] ?? null,
        ]));

        return back()->with('success', 'Question review action saved.');
    }

    public function publishAll(Request $request)
    {
        $data = $request->validate([
            'from_status' => ['nullable', Rule::in(['draft', 'review', 'archived'])],
            'class_id' => ['nullable', 'integer', 'between:1,13'],
            'subject_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = QuizQuestion::withoutGlobalScope('tenant')
            ->where('status', '!=', 'published')
            ->when($data['from_status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($data['class_id'] ?? null, fn ($q, $class) => $q->where('class_id', $class))
            ->when($data['subject_id'] ?? null, fn ($q, $subject) => $q->where('subject_id', $subject));

        $count = (clone $query)->count();

        if ($count === 0) {
            return back()->with('success', 'No unpublished questions matched — nothing to publish.');
        }

        $query->update([
            'status' => 'published',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logQuestionEvent('question.publish_all', [
            'count' => $count,
            'from_status' => $data['from_status'] ?? 'any',
            'class_id' => $data['class_id'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
        ]);

        return back()->with('success', number_format($count) . ' questions published.');
    }

    public function bulkAction(Request $request)
    {
        $data = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'min:1'],
            'action' => ['required', Rule::in(['publish', 'review', 'archive', 'delete', 'difficulty'])],
            'difficulty_score' => ['nullable', 'required_if:action,difficulty', 'integer', 'between:1,10'],
        ]);

        $ids = collect($data['question_ids'])->map(fn ($id) => (int) $id)->unique()->values();
        $questions = QuizQuestion::withoutGlobalScope('tenant')->whereIn('id', $ids)->get();

        if ($questions->isEmpty()) {
            return back()->with('success', 'No matching questions found for bulk action.');
        }

        $payload = [
            'action' => $data['action'],
            'question_ids' => $questions->pluck('id')->values()->all(),
            'count' => $questions->count(),
        ];

        if ($data['action'] === 'delete') {
            $questions->each(fn ($question) => $this->deleteLocalQuestionImage($question));
            QuizQuestion::withoutGlobalScope('tenant')->whereIn('id', $questions->pluck('id'))->delete();
        } elseif ($data['action'] === 'difficulty') {
            QuizQuestion::withoutGlobalScope('tenant')->whereIn('id', $questions->pluck('id'))->update([
                'difficulty_score' => (int) $data['difficulty_score'],
                'updated_at' => now(),
            ]);
            $payload['difficulty_score'] = (int) $data['difficulty_score'];
        } else {
            $status = [
                'publish' => 'published',
                'review' => 'review',
                'archive' => 'archived',
            ][$data['action']];

            $update = [
                'status' => $status,
                'updated_at' => now(),
            ];

            if ($status === 'published') {
                $update['approved_by'] = Auth::id();
                $update['approved_at'] = now();
            }

            QuizQuestion::withoutGlobalScope('tenant')->whereIn('id', $questions->pluck('id'))->update($update);
            $payload['status'] = $status;
        }

        $this->logQuestionEvent('question.bulk_action', $payload);

        return back()->with('success', "{$questions->count()} questions updated.");
    }

    private function validateQuestion(Request $request): array
    {
        return $request->validate([
            'class_id' => ['required', 'integer', 'between:1,10'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'chapter_id' => ['nullable', 'integer', 'min:1'],
            'topic_id' => ['nullable', 'integer', 'min:1'],
            'difficulty_score' => ['required', 'integer', 'between:1,10'],
            'question_type' => ['nullable', 'string', 'max:40'],
            'question_text' => ['required', 'string', 'max:5000'],
            'question_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'question_image_url' => ['nullable', 'url', 'max:2048'],
            'question_image_alt' => ['nullable', 'string', 'max:255'],
            'remove_question_image' => ['nullable', 'boolean'],
            'options' => ['required', 'array', 'min:2'],
            'options.A' => ['required', 'string', 'max:1000'],
            'options.B' => ['required', 'string', 'max:1000'],
            'options.C' => ['nullable', 'string', 'max:1000'],
            'options.D' => ['nullable', 'string', 'max:1000'],
            'correct_answer' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'hint' => ['nullable', 'string', 'max:1000'],
            'estimated_time' => ['nullable', 'integer', 'min:5', 'max:600'],
            'points' => ['nullable', 'integer', 'min:1', 'max:20'],
            'language' => ['nullable', 'string', 'max:12'],
            'status' => ['nullable', Rule::in(['draft', 'review', 'published'])],
        ]);
    }

    private function importCsv(string $path, string $defaultStatus): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return [0, ['Unable to read uploaded CSV file.'], $this->emptyImportSummary()];
        }

        $headers = fgetcsv($handle);
        if (! $headers) {
            fclose($handle);
            return [0, ['CSV file is empty.'], $this->emptyImportSummary()];
        }

        $headers = array_map(fn ($value) => trim(strtolower((string) $value)), $headers);
        $created = 0;
        $errors = [];
        $summary = $this->emptyImportSummary();
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $values = array_slice(array_pad($row, count($headers), null), 0, count($headers));
            $record = array_combine($headers, $values);

            if (! $record || collect($record)->filter(fn ($value) => filled($value))->isEmpty()) {
                continue;
            }

            $error = $this->validateImportRow($record, $rowNumber);
            if ($error) {
                $errors[] = $error;
                continue;
            }

            $status = filled($record['status'] ?? null)
                ? strtolower(trim((string) $record['status']))
                : $defaultStatus;
            $options = collect(['A', 'B', 'C', 'D'])
                ->map(fn ($key) => [
                    'key' => $key,
                    'text' => trim((string) ($record['option_' . strtolower($key)] ?? '')),
                ])
                ->filter(fn ($option) => filled($option['text']))
                ->values()
                ->all();
            $curriculum = $this->resolveImportCurriculum($record);

            $question = QuizQuestion::withoutGlobalScope('tenant')->create([
                'tenant_id' => null,
                'class_id' => (int) $record['class_id'],
                'subject_id' => (int) $record['subject_id'],
                'chapter_id' => $curriculum['chapter_id'],
                'topic_id' => $curriculum['topic_id'],
                'difficulty_score' => (int) $record['difficulty_score'],
                'question_type' => 'mcq',
                'question_text' => trim((string) $record['question_text']),
                'question_image_path' => null,
                'question_image_url' => filled($record['question_image_url'] ?? null) ? trim((string) $record['question_image_url']) : null,
                'question_image_alt' => filled($record['question_image_alt'] ?? null) ? trim((string) $record['question_image_alt']) : null,
                'options_json' => $options,
                'correct_answer_json' => ['answer' => strtoupper(trim((string) $record['correct_answer']))],
                'explanation' => $record['explanation'] ?: null,
                'hint' => $record['hint'] ?: null,
                'estimated_time' => filled($record['estimated_time'] ?? null) ? (int) $record['estimated_time'] : 60,
                'points' => 1,
                'language' => $record['language'] ?: 'en',
                'status' => $status,
                'visibility' => 'global',
                'created_by' => Auth::id(),
                'approved_by' => $status === 'published' ? Auth::id() : null,
                'approved_at' => $status === 'published' ? now() : null,
            ]);

            $created++;
            $summary['classes'][$question->class_id] = ($summary['classes'][$question->class_id] ?? 0) + 1;
            $summary['subjects'][$question->subject_id] = ($summary['subjects'][$question->subject_id] ?? 0) + 1;
            $summary['statuses'][$question->status] = ($summary['statuses'][$question->status] ?? 0) + 1;
            $summary['difficulties'][$question->difficulty_score] = ($summary['difficulties'][$question->difficulty_score] ?? 0) + 1;

            if (count($summary['question_ids']) < 50) {
                $summary['question_ids'][] = $question->id;
            }
        }

        fclose($handle);

        ksort($summary['classes']);
        ksort($summary['subjects']);
        ksort($summary['statuses']);
        ksort($summary['difficulties']);

        return [$created, $errors, $summary];
    }

    private function validateImportRow(array $record, int $rowNumber): ?string
    {
        foreach (['class_id', 'subject_id', 'difficulty_score', 'question_text', 'option_a', 'option_b', 'correct_answer'] as $field) {
            if (! filled($record[$field] ?? null)) {
                return "Row {$rowNumber}: {$field} is required.";
            }
        }

        $difficulty = (int) $record['difficulty_score'];
        if ($difficulty < 1 || $difficulty > 10) {
            return "Row {$rowNumber}: difficulty_score must be between 1 and 10.";
        }

        $correct = strtoupper(trim((string) $record['correct_answer']));
        if (! in_array($correct, ['A', 'B', 'C', 'D'], true)) {
            return "Row {$rowNumber}: correct_answer must be A, B, C, or D.";
        }

        if (! filled($record['option_' . strtolower($correct)] ?? null)) {
            return "Row {$rowNumber}: correct option {$correct} does not have option text.";
        }

        $status = strtolower(trim((string) ($record['status'] ?? '')));
        if ($status !== '' && ! in_array($status, ['draft', 'review', 'published'], true)) {
            return "Row {$rowNumber}: status must be draft, review, or published.";
        }

        if (filled($record['question_image_url'] ?? null) && ! filter_var($record['question_image_url'], FILTER_VALIDATE_URL)) {
            return "Row {$rowNumber}: question_image_url must be a valid URL.";
        }

        return null;
    }

    private function logQuestionEvent(string $eventType, array $payload): void
    {
        QuizEvent::withoutGlobalScope('tenant')->create([
            'tenant_id' => null,
            'event_type' => $eventType,
            'payload_json' => array_merge([
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()?->name,
            ], $payload),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    private function emptyImportSummary(): array
    {
        return [
            'classes' => [],
            'subjects' => [],
            'statuses' => [],
            'difficulties' => [],
            'question_ids' => [],
        ];
    }

    private function selectorData(): array
    {
        $classes = app(QuizGradeService::class)->options();

        $subjects = app(QuizSubjectCatalogService::class)
            ->options()
            ->map(fn ($subject) => [
                'id' => $subject->id,
                'label' => $subject->name . ' (#' . $subject->id . ')',
            ]);

        $chapters = Schema::hasTable('quiz_chapters')
            ? QuizChapter::withoutGlobalScope('tenant')
                ->where('status', 'active')
                ->orderBy('class_id')
                ->orderBy('subject_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(500)
                ->get(['id', 'class_id', 'subject_id', 'name'])
                ->map(fn ($chapter) => [
                    'id' => $chapter->id,
                    'label' => "Grade {$chapter->class_id} · Subject {$chapter->subject_id} · {$chapter->name} (#{$chapter->id})",
                ])
            : QuizQuestion::withoutGlobalScope('tenant')
                ->whereNotNull('chapter_id')
                ->select('chapter_id')
                ->distinct()
                ->orderBy('chapter_id')
                ->limit(300)
                ->pluck('chapter_id')
                ->map(fn ($id) => ['id' => $id, 'label' => 'Chapter ' . $id]);

        $topics = Schema::hasTable('quiz_topics')
            ? QuizTopic::withoutGlobalScope('tenant')
                ->where('status', 'active')
                ->orderBy('class_id')
                ->orderBy('subject_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(700)
                ->get(['id', 'chapter_id', 'class_id', 'subject_id', 'name'])
                ->map(fn ($topic) => [
                    'id' => $topic->id,
                    'label' => "Grade {$topic->class_id} · Subject {$topic->subject_id} · {$topic->name} (#{$topic->id})",
                ])
            : QuizQuestion::withoutGlobalScope('tenant')
                ->whereNotNull('topic_id')
                ->select('topic_id')
                ->distinct()
                ->orderBy('topic_id')
                ->limit(300)
                ->pluck('topic_id')
                ->map(fn ($id) => ['id' => $id, 'label' => 'Topic ' . $id]);

        return compact('classes', 'subjects', 'chapters', 'topics');
    }

    private function resolveImportCurriculum(array $record): array
    {
        $chapterId = filled($record['chapter_id'] ?? null) ? (int) $record['chapter_id'] : null;
        $topicId = filled($record['topic_id'] ?? null) ? (int) $record['topic_id'] : null;

        if (! Schema::hasTable('quiz_chapters') || ! Schema::hasTable('quiz_topics')) {
            return ['chapter_id' => $chapterId, 'topic_id' => $topicId];
        }

        if (! $chapterId && filled($record['chapter_name'] ?? null)) {
            $chapter = QuizChapter::withoutGlobalScope('tenant')->updateOrCreate(
                [
                    'tenant_id' => null,
                    'class_id' => (int) $record['class_id'],
                    'subject_id' => (int) $record['subject_id'],
                    'slug' => Str::slug((string) $record['chapter_name']),
                ],
                [
                    'name' => trim((string) $record['chapter_name']),
                    'status' => 'active',
                    'created_by' => Auth::id(),
                ]
            );
            $chapterId = $chapter->id;
        }

        if (! $topicId && filled($record['topic_name'] ?? null)) {
            $topic = QuizTopic::withoutGlobalScope('tenant')->updateOrCreate(
                [
                    'tenant_id' => null,
                    'chapter_id' => $chapterId,
                    'class_id' => (int) $record['class_id'],
                    'subject_id' => (int) $record['subject_id'],
                    'slug' => Str::slug((string) $record['topic_name']),
                ],
                [
                    'name' => trim((string) $record['topic_name']),
                    'status' => 'active',
                    'created_by' => Auth::id(),
                ]
            );
            $topicId = $topic->id;
        }

        return ['chapter_id' => $chapterId, 'topic_id' => $topicId];
    }

    private function questionSnapshot(QuizQuestion $question): array
    {
        return [
            'question_id' => $question->id,
            'class_id' => $question->class_id,
            'subject_id' => $question->subject_id,
            'chapter_id' => $question->chapter_id,
            'topic_id' => $question->topic_id,
            'difficulty_score' => $question->difficulty_score,
            'status' => $question->status,
            'visibility' => $question->visibility,
            'question_text' => str($question->question_text)->limit(180)->toString(),
            'has_image' => (bool) $question->question_image_src,
        ];
    }

    private function questionImagePayload(Request $request, ?QuizQuestion $question = null): array
    {
        $payload = [
            'question_image_path' => $question?->question_image_path,
            'question_image_url' => $question?->question_image_url,
            'question_image_alt' => $request->input('question_image_alt', $question?->question_image_alt),
        ];

        if ($request->boolean('remove_question_image')) {
            $this->deleteLocalQuestionImage($question);

            return [
                'question_image_path' => null,
                'question_image_url' => null,
                'question_image_alt' => $payload['question_image_alt'],
            ];
        }

        if ($request->hasFile('question_image')) {
            $this->deleteLocalQuestionImage($question);

            return [
                'question_image_path' => $request->file('question_image')->store('quiz/questions', 'public'),
                'question_image_url' => null,
                'question_image_alt' => $payload['question_image_alt'],
            ];
        }

        $url = trim((string) $request->input('question_image_url', ''));
        if ($url !== '') {
            $this->deleteLocalQuestionImage($question);

            return [
                'question_image_path' => null,
                'question_image_url' => $url,
                'question_image_alt' => $payload['question_image_alt'],
            ];
        }

        if ($question?->question_image_url && $request->has('question_image_url')) {
            $payload['question_image_url'] = null;
        }

        return $payload;
    }

    private function deleteLocalQuestionImage(?QuizQuestion $question): void
    {
        if ($question?->question_image_path) {
            Storage::disk('public')->delete($question->question_image_path);
        }
    }
}
