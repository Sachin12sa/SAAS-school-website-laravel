<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\SiteSetting;
use App\Support\WebsiteTemplate;
use Illuminate\Http\Request;
use Carbon\Carbon;

/**
 * PublicCalendarController
 *
 * Shows the school academic calendar on the public website.
 * Displays events, holidays, exam dates from the SMS calendar module.
 *
 * Audience filtering: only shows events with audience = 'all' | 'students' | 'parents'
 * (staff-only events are hidden from the public website)
 */
class PublicCalendarController extends Controller
{
    public function index(Request $request)
    {
        $settings = SiteSetting::pluck('value', 'key')->toArray();

        // Month navigation
        $year  = (int) $request->get('year',  now()->year);
        $month = (int) $request->get('month', now()->month);

        // Clamp to valid range
        $year  = max(2020, min($year, now()->year + 2));
        $month = max(1, min($month, 12));

        $current  = Carbon::createFromDate($year, $month, 1);
        $previous = $current->copy()->subMonth();
        $next     = $current->copy()->addMonth();

        // Fetch public events for this month
        $events = CalendarEvent::whereIn('audience', ['all', 'students', 'parents'])
            ->whereMonth('start_date', $month)
            ->whereYear('start_date', $year)
            ->orderBy('start_date')
            ->get();

        // Upcoming events (next 30 days from today) for sidebar
        $upcomingEvents = CalendarEvent::whereIn('audience', ['all', 'students', 'parents'])
            ->where('start_date', '>=', now())
            ->where('start_date', '<=', now()->addDays(30))
            ->orderBy('start_date')
            ->limit(8)
            ->get();

        // Holidays this month
        $holidays = $events->where('is_holiday', true);

        // Build calendar grid data: events indexed by day
        $eventsByDay = $events->groupBy(fn ($e) => Carbon::parse($e->start_date)->day);

        // Build the month grid (first day offset + days in month)
        $firstDayOfWeek = $current->copy()->startOfMonth()->dayOfWeek; // 0=Sun
        $daysInMonth    = $current->daysInMonth;

        return view(WebsiteTemplate::view('calendar'), compact(
            'settings', 'current', 'previous', 'next',
            'events', 'upcomingEvents', 'holidays',
            'eventsByDay', 'firstDayOfWeek', 'daysInMonth',
            'year', 'month'
        ));
    }

    /**
     * AJAX: return events for a given month as JSON (used by nav dropdown).
     */
    public function upcomingJson(Request $request)
    {
        $events = CalendarEvent::whereIn('audience', ['all', 'students', 'parents'])
            ->where('start_date', '>=', now()->startOfDay())
            ->where('start_date', '<=', now()->addDays(14))
            ->orderBy('start_date')
            ->limit(6)
            ->get(['id', 'title', 'start_date', 'category', 'is_holiday', 'color']);

        return response()->json($events->map(fn ($e) => [
            'id'         => $e->id,
            'title'      => $e->title,
            'date'       => Carbon::parse($e->start_date)->format('M j'),
            'day'        => Carbon::parse($e->start_date)->format('D'),
            'category'   => $e->category,
            'is_holiday' => $e->is_holiday,
            'color'      => $e->color ?? (CalendarEvent::CATEGORIES[$e->category]['color'] ?? '#64748b'),
            'icon'       => CalendarEvent::CATEGORIES[$e->category]['icon'] ?? 'bi-calendar-event',
        ]));
    }
}
