<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassSubjectTimetableModel;
use App\Models\User;
use App\Models\WeekModel;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimetableApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/timetable
     * Returns full weekly timetable for the authenticated user.
     * - Student: their class timetable
     * - Teacher: their teaching schedule across all classes
     * - Admin: requires ?class_id=&section_id=
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = ClassSubjectTimetableModel::with(['subject', 'teacher', 'classModel', 'section'])
            ->where('is_delete', 0)
            ->orderBy('week_id')
            ->orderBy('start_time');

        $userType = (int) $user->user_type;

        if ($userType === 3) {
            // Student — scope to their class and section
            $query->where('class_id', $user->class_id)
                  ->where(fn($q) => $q->where('section_id', $user->section_id)->orWhereNull('section_id'));
        } elseif ($userType === 4) {
            // Parent with ?student_id= — scope to that child's class
            if (! $request->filled('student_id')) {
                return $this->error('student_id is required for parent timetable view.', 422);
            }
            $child = User::find((int) $request->input('student_id'));
            if (! $child) {
                return $this->error('Student not found.', 404);
            }
            $query->where('class_id', $child->class_id)
                  ->where(fn($q) => $q->where('section_id', $child->section_id)->orWhereNull('section_id'));
        } elseif ($userType === 2) {
            // Teacher — all slots they are assigned to
            $query->where('teacher_id', $user->id);
        } else {
            // Admin — must supply class_id
            if ($request->filled('class_id')) {
                $query->where('class_id', $request->input('class_id'));
                if ($request->filled('section_id')) {
                    $query->where('section_id', $request->input('section_id'));
                }
            } else {
                // Admin without class_id — return empty timetable (no error)
                // so the Flutter screen shows empty state gracefully
                return $this->success(['timetable' => [], 'hint' => 'Select a class to view timetable']);
            }
        }

        try {
            $slots = $query->get();
        } catch (\Throwable $e) {
            return $this->success(['timetable' => []]);
        }

        // Group by day of week
        try {
            $days = WeekModel::orderBy('id')->get(['id', 'name']);
        } catch (\Throwable $e) {
            // WeekModel table may not be set up — return empty timetable
            return $this->success(['timetable' => []]);
        }

        if ($days->isEmpty()) {
            // No week data — build default Mon-Sun structure with empty slots
            $defaultDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
            $grouped = collect($defaultDays)->mapWithKeys(fn($d) => [$d => []]);
            return $this->success(['timetable' => $grouped]);
        }

        $grouped = $days->mapWithKeys(function ($day) use ($slots) {
            $daySlots = $slots->where('week_id', $day->id)->values()->map(function ($slot) {
                return [
                    'id'          => $slot->id,
                    'subject_name'=> $slot->subject?->name ?? $slot->title ?? 'Class',
                    'teacher_name'=> $slot->teacher ? trim($slot->teacher->name . ' ' . ($slot->teacher->last_name ?? '')) : null,
                    'class_name'  => $slot->classModel?->name ?? null,
                    'section_name'=> $slot->section?->name ?? null,
                    'start_time'  => $slot->start_time,
                    'end_time'    => $slot->end_time,
                    'room'        => $slot->room_number,
                    'is_break'    => (bool) ($slot->is_break ?? false),
                    'period_number' => $slot->period_number ?? null,
                ];
            });
            return [$day->name => $daySlots];
        });

        return $this->success(['timetable' => $grouped]);
    }

    /**
     * GET /api/v1/timetable/today
     * Returns only today's slots.
     */
    public function today(Request $request): JsonResponse
    {
        $user    = $request->user();
        $dayName = now()->format('l'); // Monday, Tuesday, etc.

        $dayModel = WeekModel::where('name', 'like', '%' . $dayName . '%')->first();
        if (! $dayModel) {
            return $this->success(['slots' => [], 'day' => $dayName]);
        }

        $query = ClassSubjectTimetableModel::with(['subject', 'teacher'])
            ->where('week_id', $dayModel->id)
            ->where('is_delete', 0)
            ->orderBy('start_time');

        if ((int) $user->user_type === 3) {
            $query->where('class_id', $user->class_id);
        } elseif ((int) $user->user_type === 2) {
            $query->where('teacher_id', $user->id);
        }

        $slots = $query->get()->map(function ($slot) {
            return [
                'id'          => $slot->id,
                'subject'     => $slot->subject?->name ?? $slot->title,
                'teacher'     => $slot->teacher ? trim($slot->teacher->name . ' ' . ($slot->teacher->last_name ?? '')) : null,
                'start_time'  => $slot->start_time,
                'end_time'    => $slot->end_time,
                'room_number' => $slot->room_number,
                'is_break'    => (bool) $slot->is_break,
            ];
        });

        return $this->success(['day' => $dayName, 'slots' => $slots]);
    }
}
