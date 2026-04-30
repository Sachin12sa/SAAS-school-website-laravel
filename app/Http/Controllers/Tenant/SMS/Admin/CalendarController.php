<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Helpers\NepaliCalendar;
use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Services\Calendar\EventService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(private readonly EventService $events)
    {
    }

    public function index(Request $request): View
    {
        $upcoming = $this->events->queryForUser($request->user(), 'sms')
            ->where('start_date', '>=', now()->startOfDay())
            ->orderBy('start_date')
            ->limit(8)
            ->get();

        return view('tenant.sms.admin.calendar.index', [
            'header_title' => 'School Calendar',
            'categories' => CalendarEvent::CATEGORIES,
            'audiences' => CalendarEvent::AUDIENCES,
            'classes' => ClassModel::getClass(),
            'sections' => ClassSectionModel::getAllActiveSections(),
            'upcoming' => $upcoming,
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date'],
            'workspace' => ['nullable', 'string', 'max:40'],
        ]);

        return response()->json($this->events->calendarPayload(
            $this->events->rangeForUser($request->user(), $data['start'], $data['end'], $data['workspace'] ?? 'sms'),
            $data['start'],
            $data['end'],
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->events->normalize($this->validatedData($request));
        $conflicts = $this->events->holidayConflicts($data);

        if ($conflicts->isNotEmpty() && !$request->boolean('confirm_conflict')) {
            return back()
                ->withInput()
                ->with('error', 'This exam overlaps a holiday: ' . $conflicts->pluck('title')->implode(', ') . '. Please confirm before saving.');
        }

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('calendar-events', 'public');
        }
        unset($data['attachment'], $data['confirm_conflict'], $data['event_id']);

        CalendarEvent::create(array_merge($data, [
            'tenant_id' => tenant('id'),
            'created_by' => Auth::id(),
        ]));

        $redirect = back()->with('success', 'Calendar event created successfully.');

        if ($conflicts->isNotEmpty()) {
            $redirect->with('warning', 'Saved with a holiday conflict.');
        }

        return $redirect;
    }

    public function update(Request $request, CalendarEvent $calendarEvent): RedirectResponse|JsonResponse
    {
        $data = $request->has('drag_update')
            ? $this->events->normalize($request->validate([
                'start_date' => ['required', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
                'is_all_day' => ['nullable', 'boolean'],
                'drag_update' => ['required', 'boolean'],
            ]) + $calendarEvent->only([
                'title', 'description', 'category', 'workspace', 'color', 'is_holiday',
                'is_recurring', 'recurrence_rule', 'audience', 'target_role', 'class_id', 'section_id',
            ]))
            : $this->events->normalize($this->validatedData($request));

        $conflicts = $this->events->holidayConflicts($data, $calendarEvent);

        if ($conflicts->isNotEmpty() && !$request->boolean('confirm_conflict') && !$request->expectsJson()) {
            return back()
                ->withInput()
                ->with('error', 'This exam overlaps a holiday: ' . $conflicts->pluck('title')->implode(', ') . '. Please confirm before saving.');
        }

        if ($request->hasFile('attachment')) {
            if ($calendarEvent->attachment_path) {
                Storage::disk('public')->delete($calendarEvent->attachment_path);
            }
            $data['attachment_path'] = $request->file('attachment')->store('calendar-events', 'public');
        }
        unset($data['attachment'], $data['confirm_conflict'], $data['event_id'], $data['drag_update']);

        $calendarEvent->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'warning' => $conflicts->isNotEmpty() ? 'This exam overlaps a holiday.' : null,
            ]);
        }

        $redirect = back()->with('success', 'Calendar event updated successfully.');

        if ($conflicts->isNotEmpty()) {
            $redirect->with('warning', 'Saved with a holiday conflict.');
        }

        return $redirect;
    }

    public function destroy(CalendarEvent $calendarEvent): RedirectResponse
    {
        $calendarEvent->delete();

        return back()->with('success', 'Calendar event deleted successfully.');
    }

    public function conflicts(Request $request): JsonResponse
    {
        $data = $this->events->normalize($this->validatedData($request, false));
        $ignore = $request->filled('event_id') ? CalendarEvent::find($request->integer('event_id')) : null;
        $conflicts = $this->events->holidayConflicts($data, $ignore);

        return response()->json([
            'conflict' => $conflicts->isNotEmpty(),
            'message' => $conflicts->isNotEmpty()
                ? 'This exam overlaps a holiday: ' . $conflicts->pluck('title')->implode(', ') . '. Save anyway?'
                : null,
            'events' => $conflicts->map(fn (CalendarEvent $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'date' => $event->start_date?->format('Y-m-d'),
            ])->values(),
        ]);
    }

    public function bsDates(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
        ]);

        $start = Carbon::parse($data['start'])->startOfDay();
        $end = Carbon::parse($data['end'])->startOfDay();

        if ($start->diffInDays($end) > 70) {
            $end = $start->copy()->addDays(70);
        }

        $dates = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $dates[$date->toDateString()] = NepaliCalendar::format($date, 'short');
        }

        return response()->json($dates);
    }

    public function attachment(CalendarEvent $calendarEvent)
    {
        abort_unless($calendarEvent->attachment_path && Storage::disk('public')->exists($calendarEvent->attachment_path), 404);

        return Storage::disk('public')->download($calendarEvent->attachment_path);
    }

    private function validatedData(Request $request, bool $includeAttachment = true): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(array_keys(CalendarEvent::CATEGORIES))],
            'workspace' => ['required', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:20'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_all_day' => ['nullable', 'boolean'],
            'is_recurring' => ['nullable', 'boolean'],
            'recurrence_rule' => ['nullable', 'in:none,monthly,yearly'],
            'audience' => ['required', Rule::in(array_keys(CalendarEvent::AUDIENCES))],
            'target_role' => ['nullable', 'in:admin,staff,student,parent'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'section_id' => ['nullable', 'integer', 'exists:class_sections,id'],
            'confirm_conflict' => ['nullable', 'boolean'],
            'event_id' => ['nullable', 'integer', 'exists:calendar_events,id'],
        ];

        if ($includeAttachment) {
            $rules['attachment'] = ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png'];
        }

        return $request->validate($rules);
    }
}
