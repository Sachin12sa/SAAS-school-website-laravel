<?php

namespace App\Services\Calendar;

use App\Helpers\NepaliCalendar;
use App\Models\CalendarEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EventService
{
    public function queryForUser(User $user, ?string $workspace = null): Builder
    {
        $query = CalendarEvent::query()
            ->with(['classModel:id,name', 'section:id,name'])
            ->when($workspace, fn ($q) => $q->where('workspace', $workspace));

        if ((int) $user->user_type === 1) {
            return $query;
        }

        return $query
            ->where(function ($q) use ($user) {
                $q->where('audience', 'all')
                    ->orWhere(function ($roleQuery) use ($user) {
                        $roleQuery->where('audience', 'role')
                            ->where('target_role', $this->roleKey($user));
                    })
                    ->orWhere(function ($roleAliasQuery) use ($user) {
                        $roleAliasQuery->whereIn('audience', $this->audienceAliases($user));
                    });

                if ((int) $user->user_type === 3) {
                    $q->orWhere(function ($studentQuery) use ($user) {
                        $studentQuery->where('audience', 'class')
                            ->where('class_id', $user->class_id);
                    })->orWhere(function ($sectionQuery) use ($user) {
                        $sectionQuery->where('audience', 'section')
                            ->where('class_id', $user->class_id)
                            ->where('section_id', $user->section_id);
                    });
                }
            });
    }

    public function rangeForUser(User $user, string $start, string $end, ?string $workspace = null): Collection
    {
        $rangeStart = Carbon::parse($start)->startOfDay();
        $rangeEnd = Carbon::parse($end)->endOfDay();

        return $this->queryForUser($user, $workspace)
            ->where('start_date', '<=', $rangeEnd)
            ->where(function ($q) use ($rangeStart) {
                $q->where('is_recurring', true)
                    ->orWhere(function ($singleDayQuery) use ($rangeStart) {
                        $singleDayQuery->whereNull('end_date')
                            ->where('start_date', '>=', $rangeStart);
                    })
                    ->orWhere('end_date', '>=', $rangeStart);
            })
            ->orderBy('start_date')
            ->get();
    }

    public function calendarPayload(Collection $events, ?string $rangeStart = null, ?string $rangeEnd = null): array
    {
        $payload = collect();

        foreach ($events as $event) {
            foreach ($this->expandEvent($event, $rangeStart, $rangeEnd) as $occurrence) {
                $payload->push($this->eventPayload($event, $occurrence['start'], $occurrence['end']));
            }
        }

        return $payload->values()->all();
    }

    private function eventPayload(CalendarEvent $event, ?Carbon $start = null, ?Carbon $end = null): array
    {
        $start ??= $event->start_date;
        $end ??= $event->end_date;

        return [
            'id' => (string) $event->id,
            'title' => $event->title,
            'start' => $start?->toIso8601String(),
            'end' => $end?->toIso8601String(),
            'allDay' => $event->is_all_day,
            'editable' => !$event->is_recurring,
            'backgroundColor' => $event->color,
            'borderColor' => $event->color,
            'textColor' => '#ffffff',
            'extendedProps' => [
                'description' => $event->description,
                'category' => $event->category,
                'category_label' => $event->categoryLabel(),
                'category_icon' => $event->categoryIcon(),
                'audience' => $event->audience,
                'target_role' => $event->target_role,
                'class_id' => $event->class_id,
                'section_id' => $event->section_id,
                'class_name' => $event->classModel?->name,
                'section_name' => $event->section?->name,
                'workspace' => $event->workspace,
                'color' => $event->color,
                'attachment_url' => $event->attachment_path ? route('admin.calendar.attachment', $event) : null,
                'attachment_name' => $event->attachment_path ? basename($event->attachment_path) : null,
                'is_holiday' => $event->is_holiday,
                'is_recurring' => $event->is_recurring,
                'recurrence_rule' => $event->recurrence_rule,
                'is_system_generated' => $event->is_system_generated,
                'start_bs_date' => NepaliCalendar::format($start, 'Y-m-d'),
                'end_bs_date' => $end ? NepaliCalendar::format($end, 'Y-m-d') : null,
            ],
        ];
    }

    private function expandEvent(CalendarEvent $event, ?string $rangeStart = null, ?string $rangeEnd = null): array
    {
        if (!$event->is_recurring || !in_array($event->recurrence_rule, ['monthly', 'yearly'], true) || !$rangeStart || !$rangeEnd) {
            return [['start' => $event->start_date, 'end' => $event->end_date]];
        }

        $startBoundary = Carbon::parse($rangeStart)->startOfDay();
        $endBoundary = Carbon::parse($rangeEnd)->endOfDay();
        $durationSeconds = $event->end_date ? $event->start_date->diffInSeconds($event->end_date, false) : null;
        $cursor = $event->start_date->copy();
        $occurrences = [];
        $guard = 0;

        while ($cursor->lt($startBoundary) && $guard < 240) {
            $cursor = $event->recurrence_rule === 'monthly'
                ? $cursor->copy()->addMonthNoOverflow()
                : $cursor->copy()->addYearNoOverflow();
            $guard++;
        }

        while ($cursor->lte($endBoundary) && count($occurrences) < 80) {
            $occurrenceEnd = $durationSeconds !== null ? $cursor->copy()->addSeconds($durationSeconds) : null;
            $occurrences[] = ['start' => $cursor->copy(), 'end' => $occurrenceEnd];
            $cursor = $event->recurrence_rule === 'monthly'
                ? $cursor->copy()->addMonthNoOverflow()
                : $cursor->copy()->addYearNoOverflow();
        }

        return $occurrences;
    }

    public function normalize(array $data): array
    {
        $category = $data['category'] ?? 'academic';
        $data['workspace'] = $data['workspace'] ?? 'sms';
        $data['recurrence_rule'] = ($data['recurrence_rule'] ?? 'none') ?: 'none';
        $data['color'] = $data['color'] ?: (CalendarEvent::CATEGORIES[$category]['color'] ?? '#0d9488');
        $data['is_all_day'] = (bool) ($data['is_all_day'] ?? false);
        $data['is_holiday'] = $category === 'holiday' || (bool) ($data['is_holiday'] ?? false);
        $data['is_recurring'] = $data['recurrence_rule'] !== 'none';
        if (!$data['is_recurring']) {
            $data['recurrence_rule'] = null;
        }
        $data['start_date'] = Carbon::parse($data['start_date']);
        $data['end_date'] = !empty($data['end_date']) ? Carbon::parse($data['end_date']) : null;
        $data['start_bs_date'] = NepaliCalendar::format($data['start_date'], 'Y-m-d');
        $data['end_bs_date'] = $data['end_date'] ? NepaliCalendar::format($data['end_date'], 'Y-m-d') : null;

        if (($data['audience'] ?? 'all') !== 'role') {
            $data['target_role'] = null;
        }
        if (!in_array(($data['audience'] ?? 'all'), ['class', 'section'], true)) {
            $data['class_id'] = null;
        }
        if (($data['audience'] ?? 'all') !== 'section') {
            $data['section_id'] = null;
        }

        return $data;
    }

    public function holidayConflicts(array $data, ?CalendarEvent $ignore = null): Collection
    {
        if (($data['category'] ?? null) !== 'exam') {
            return collect();
        }

        $start = Carbon::parse($data['start_date']);
        $end = !empty($data['end_date']) ? Carbon::parse($data['end_date']) : $start->copy()->endOfDay();

        return CalendarEvent::query()
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->getKey()))
            ->where('is_holiday', true)
            ->where('start_date', '<=', $end)
            ->where(function ($q) use ($start) {
                $q->whereNull('end_date')->whereDate('start_date', '>=', $start->toDateString())
                    ->orWhere('end_date', '>=', $start);
            })
            ->orderBy('start_date')
            ->get(['id', 'title', 'start_date', 'end_date']);
    }

    public function hasHolidayConflict(array $data, ?CalendarEvent $ignore = null): bool
    {
        return $this->holidayConflicts($data, $ignore)->isNotEmpty();
    }

    private function roleKey(User $user): string
    {
        return match ((int) $user->user_type) {
            1 => 'admin',
            2, 5, 6 => 'staff',
            3 => 'student',
            4 => 'parent',
            default => 'user',
        };
    }

    private function audienceAliases(User $user): array
    {
        return match ((int) $user->user_type) {
            1 => ['staff'],
            2, 5, 6 => ['staff'],
            3 => ['students'],
            4 => ['parents'],
            default => [],
        };
    }
}
