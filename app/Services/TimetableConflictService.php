<?php

namespace App\Services;

use App\Models\ClassSectionModel;
use App\Models\ClassSubjectTimetableModel;
use App\Models\StaffAvailability;
use App\Models\Subject;
use App\Models\User;
use App\Models\WeekModel;
use Illuminate\Support\Collection;

class TimetableConflictService
{
    public function __construct(private StaffContractService $staffContracts)
    {
    }

    public function validateRows(int $classId, ?int $sectionId, int $weekId, array $rows): array
    {
        $conflicts = [];

        // Keep each row's human-friendly label (period number + time range) so every
        // message below can point the admin to the exact row that caused it.
        $candidateRows = collect($rows)
            ->values()
            ->map(fn ($row, $i) => $row + ['_no' => $i + 1])
            ->filter(fn ($row) => empty($row['is_break']) && ! empty($row['subject_id']) && ! empty($row['start_time']) && ! empty($row['end_time']))
            ->map(function ($row) {
                $row['_label'] = 'Period '.$row['_no'].' ('.$row['start_time'].'–'.$row['end_time'].')';

                return $row;
            })
            ->values();

        foreach ($candidateRows as $row) {
            if ($row['start_time'] >= $row['end_time']) {
                $conflicts[] = $row['_label'].': end time must be after start time.';
            }
        }

        $conflicts = array_merge($conflicts, $this->internalConflicts($candidateRows));
        $conflicts = array_merge($conflicts, $this->dailyLoadConflicts($classId, $sectionId, $weekId, $candidateRows));
        $conflicts = array_merge($conflicts, $this->databaseConflicts($classId, $sectionId, $weekId, $candidateRows));

        return array_values(array_unique($conflicts));
    }

    private function internalConflicts(Collection $rows): array
    {
        $conflicts = [];

        for ($i = 0; $i < $rows->count(); $i++) {
            for ($j = $i + 1; $j < $rows->count(); $j++) {
                $a = $rows[$i];
                $b = $rows[$j];

                if (! $this->overlaps($a['start_time'], $a['end_time'], $b['start_time'], $b['end_time'])) {
                    continue;
                }

                $pair = $a['_label'].' and '.$b['_label'];

                if (! empty($a['teacher_id']) && ! empty($b['teacher_id']) && (int) $a['teacher_id'] === (int) $b['teacher_id']) {
                    $conflicts[] = $pair.' overlap and are given to the same teacher — a teacher cannot take two periods at once.';

                    continue;
                }

                if (! empty($a['classroom_id']) && ! empty($b['classroom_id']) && (int) $a['classroom_id'] === (int) $b['classroom_id']) {
                    $conflicts[] = $pair.' overlap and use the same classroom — one room cannot host two periods at once.';

                    continue;
                }

                if (! empty($a['room_number']) && ! empty($b['room_number']) && $this->sameText($a['room_number'], $b['room_number'])) {
                    $conflicts[] = $pair.' overlap and use the same room — one room cannot host two periods at once.';

                    continue;
                }

                $conflicts[] = $pair.' overlap in time — a class can only attend one subject at a time.';
            }
        }

        return $conflicts;
    }

    private function databaseConflicts(int $classId, ?int $sectionId, int $weekId, Collection $rows): array
    {
        $conflicts = [];
        $week = WeekModel::find($weekId);

        foreach ($rows as $row) {
            $start = $row['start_time'];
            $end = $row['end_time'];
            $label = $row['_label'] ?? ('the '.$start.'–'.$end.' period');

            $teacherConflict = null;
            if (! empty($row['teacher_id'])) {
                if ($availabilityConflict = $this->staffContracts->availabilityConflict((int) $row['teacher_id'], $weekId, $start, $end)) {
                    $conflicts[] = $label.': '.$availabilityConflict;
                }

                $teacherConflict = ClassSubjectTimetableModel::with(['teacher', 'classRoom', 'section'])
                    ->where('week_id', $weekId)
                    ->where('teacher_id', $row['teacher_id'])
                    ->where('is_break', 0)
                    ->where(function ($q) use ($classId, $sectionId) {
                        $q->where('class_id', '!=', $classId)
                            ->orWhere(function ($nested) use ($classId, $sectionId) {
                                $nested->where('class_id', $classId)
                                    ->when($sectionId, fn ($sq) => $sq->where('section_id', '!=', $sectionId), fn ($sq) => $sq->whereNotNull('section_id'));
                            });
                    })
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->first();
            }

            if ($teacherConflict) {
                $conflicts[] = $label.': '.sprintf(
                    '%s is already teaching %s%s on %s from %s to %s.',
                    $teacherConflict->teacher?->name ?? 'Selected teacher',
                    $teacherConflict->classRoom?->name ?? 'another class',
                    $teacherConflict->section?->name ? ' - Section '.$teacherConflict->section->name : '',
                    $week?->name ?? 'this day',
                    $teacherConflict->start_time,
                    $teacherConflict->end_time
                );
            }

            if (! empty($row['classroom_id'])) {
                $roomConflict = ClassSubjectTimetableModel::with(['physicalRoom', 'classRoom', 'section'])
                    ->where('week_id', $weekId)
                    ->where('is_break', 0)
                    ->where('classroom_id', $row['classroom_id'])
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->where(function ($q) use ($classId, $sectionId) {
                        $q->where('class_id', '!=', $classId)
                            ->orWhere(function ($nested) use ($classId, $sectionId) {
                                $nested->where('class_id', $classId)
                                    ->when($sectionId, fn ($sq) => $sq->where('section_id', '!=', $sectionId), fn ($sq) => $sq->whereNotNull('section_id'));
                            });
                    })
                    ->first();

                if ($roomConflict) {
                    $conflicts[] = $label.': '.sprintf(
                        '%s is already used by %s%s on %s from %s to %s.',
                        $roomConflict->physicalRoom?->name ?? 'Selected classroom',
                        $roomConflict->classRoom?->name ?? 'another class',
                        $roomConflict->section?->name ? ' - Section '.$roomConflict->section->name : '',
                        $week?->name ?? 'this day',
                        $roomConflict->start_time,
                        $roomConflict->end_time
                    );
                }
            } elseif (! empty($row['room_number'])) {
                $roomConflict = ClassSubjectTimetableModel::with(['classRoom', 'section'])
                    ->where('week_id', $weekId)
                    ->where('is_break', 0)
                    ->where('room_number', trim($row['room_number']))
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->where(function ($q) use ($classId, $sectionId) {
                        $q->where('class_id', '!=', $classId)
                            ->orWhere(function ($nested) use ($classId, $sectionId) {
                                $nested->where('class_id', $classId)
                                    ->when($sectionId, fn ($sq) => $sq->where('section_id', '!=', $sectionId), fn ($sq) => $sq->whereNotNull('section_id'));
                            });
                    })
                    ->first();

                if ($roomConflict) {
                    $conflicts[] = $label.': '.sprintf(
                        'Room %s is already used by %s%s on %s from %s to %s.',
                        trim($row['room_number']),
                        $roomConflict->classRoom?->name ?? 'another class',
                        $roomConflict->section?->name ? ' - Section '.$roomConflict->section->name : '',
                        $week?->name ?? 'this day',
                        $roomConflict->start_time,
                        $roomConflict->end_time
                    );
                }
            }
        }

        return $conflicts;
    }

    private function dailyLoadConflicts(int $classId, ?int $sectionId, int $weekId, Collection $rows): array
    {
        $conflicts = [];
        $teacherRows = $rows->filter(fn ($row) => ! empty($row['teacher_id']))->groupBy(fn ($row) => (int) $row['teacher_id']);

        foreach ($teacherRows as $teacherId => $teacherSlots) {
            $availability = StaffAvailability::where('staff_id', $teacherId)
                ->where('week_id', $weekId)
                ->first();

            if (! $availability?->max_periods_per_day) {
                continue;
            }

            $existingCount = ClassSubjectTimetableModel::where('week_id', $weekId)
                ->where('teacher_id', $teacherId)
                ->where('is_break', 0)
                ->where(function ($q) use ($classId, $sectionId) {
                    $q->where('class_id', '!=', $classId)
                        ->orWhere(function ($nested) use ($classId, $sectionId) {
                            $nested->where('class_id', $classId)
                                ->when($sectionId, fn ($sq) => $sq->where('section_id', '!=', $sectionId), fn ($sq) => $sq->whereNotNull('section_id'));
                        });
                })
                ->count();

            $candidateCount = $teacherSlots->count();
            if (($existingCount + $candidateCount) > (int) $availability->max_periods_per_day) {
                $teacherName = User::whereKey($teacherId)->value('name') ?? 'Selected teacher';
                $dayName = WeekModel::whereKey($weekId)->value('name') ?? 'this day';
                $conflicts[] = sprintf(
                    '%s would have %d periods on %s, over their daily limit of %d (%d already scheduled in other classes + %d here). Raise the limit in Staff Availability or move a period to another teacher.',
                    $teacherName,
                    $existingCount + $candidateCount,
                    $dayName,
                    (int) $availability->max_periods_per_day,
                    $existingCount,
                    $candidateCount
                );
            }
        }

        return $conflicts;
    }

    public function freeTeachers(int $weekId, string $startTime, string $endTime, ?int $subjectId = null): Collection
    {
        $busyTeacherIds = ClassSubjectTimetableModel::where('week_id', $weekId)
            ->where('is_break', 0)
            ->whereNotNull('teacher_id')
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->pluck('teacher_id')
            ->unique();

        $teachers = User::where('user_type', 2)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->whereNotIn('id', $busyTeacherIds)
            ->orderBy('name')
            ->get();

        $teachers = $teachers->filter(fn ($teacher) => ! $this->staffContracts
            ->availabilityConflict((int) $teacher->id, $weekId, $startTime, $endTime))
            ->filter(fn ($teacher) => ! $this->isAtDailyLoadLimit((int) $teacher->id, $weekId))
            ->values();

        $weeklyLoads = ClassSubjectTimetableModel::where('week_id', $weekId)
            ->where('is_break', 0)
            ->whereNotNull('teacher_id')
            ->selectRaw('teacher_id, COUNT(*) as periods')
            ->groupBy('teacher_id')
            ->pluck('periods', 'teacher_id');

        if (! $subjectId) {
            return $teachers->sortBy(fn ($teacher) => (int) ($weeklyLoads[$teacher->id] ?? 0))->values();
        }

        $subject = Subject::find($subjectId);
        if (! $subject) {
            return $teachers->sortBy(fn ($teacher) => (int) ($weeklyLoads[$teacher->id] ?? 0))->values();
        }

        return $teachers
            ->sortBy(fn ($teacher) => [
                str_contains(strtolower($teacher->qualification ?? ''), strtolower($subject->name)) ? 0 : 1,
                (int) ($weeklyLoads[$teacher->id] ?? 0),
                strtolower($teacher->name ?? ''),
            ])
            ->values();
    }

    private function isAtDailyLoadLimit(int $teacherId, int $weekId): bool
    {
        $availability = StaffAvailability::where('staff_id', $teacherId)
            ->where('week_id', $weekId)
            ->first();

        if (! $availability?->max_periods_per_day) {
            return false;
        }

        $count = ClassSubjectTimetableModel::where('week_id', $weekId)
            ->where('teacher_id', $teacherId)
            ->where('is_break', 0)
            ->count();

        return $count >= (int) $availability->max_periods_per_day;
    }

    private function overlaps(string $aStart, string $aEnd, string $bStart, string $bEnd): bool
    {
        return $aStart < $bEnd && $aEnd > $bStart;
    }

    private function sameText(string $a, string $b): bool
    {
        return strtolower(trim($a)) === strtolower(trim($b));
    }
}
