<?php

namespace App\Services\AI\Tools;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Read-only tool: a class's weekly timetable (day, subject, teacher, time).
 * Scoped by role — a student sees their own class, a teacher their assigned
 * classes, an admin any class. The raw query is tenant-scoped by hand
 * (DB::table bypasses HasTenantScope).
 */
class GetClassTimetableTool implements AiTool
{
    public function name(): string
    {
        return 'get_class_timetable';
    }

    public function description(): string
    {
        return "Get a class's weekly timetable (day, subject, teacher and time per period).";
    }

    public function parameters(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'class_id' => [
                    // string|integer: LLMs emit ids as strings and strict provider
                    // validators reject the mismatch; resolveClassId() coerces (int).
                    'type'        => ['integer', 'string'],
                    'description' => 'The class id. Required for admins/teachers; omit as a student to use your own class.',
                ],
            ],
            'required' => [],
        ];
    }

    public function isWrite(): bool
    {
        return false;
    }

    public function authorize(User $user, array $args): bool
    {
        $classId = $this->resolveClassId($user, $args);
        if ($classId === null) {
            return false;
        }

        return match ((int) $user->user_type) {
            1       => true, // admin — any class
            2       => in_array($classId, $user->teacherScope()->assignedClassIds(), true), // teacher — assigned
            3       => $classId === (int) $user->class_id, // student — own class
            default => false,
        };
    }

    public function execute(User $user, array $args): array
    {
        $classId = $this->resolveClassId($user, $args);

        $rows = DB::table('class_subject_timetables as t')
            ->where('t.tenant_id', tenant('id'))
            ->where('t.is_delete', 0)
            ->where('t.class_id', $classId)
            ->leftJoin('weeks as w', 'w.id', '=', 't.week_id')
            ->leftJoin('subjects as s', 's.id', '=', 't.subject_id')
            ->leftJoin('users as u', 'u.id', '=', 't.teacher_id')
            ->orderBy('w.sort_order')
            ->orderBy('t.start_time')
            ->limit(80)
            ->get(['w.name as day', 's.name as subject', 'u.name as teacher', 't.start_time', 't.end_time', 't.is_break', 't.title']);

        return [
            'class_id' => $classId,
            'periods'  => $rows->map(fn ($r) => [
                'day'     => $r->day,
                'subject' => $r->is_break ? ($r->title ?: 'Break') : $r->subject,
                'teacher' => $r->teacher,
                'start'   => $r->start_time,
                'end'     => $r->end_time,
            ])->all(),
        ];
    }

    private function resolveClassId(User $user, array $args): ?int
    {
        if ((int) $user->user_type === 3) {
            return $user->class_id ? (int) $user->class_id : null;
        }

        return isset($args['class_id']) ? (int) $args['class_id'] : null;
    }
}
