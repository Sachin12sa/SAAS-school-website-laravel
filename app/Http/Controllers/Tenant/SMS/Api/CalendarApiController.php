<?php

namespace App\Http\Controllers\Tenant\SMS\Api;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/calendar
     * Query params: ?from=YYYY-MM-DD&to=YYYY-MM-DD&category=holiday|exam|fee|academic
     */
    public function index(Request $request): JsonResponse
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to   = $request->input('to',   now()->endOfMonth()->toDateString());

        $query = CalendarEvent::whereBetween('start_date', [$from, $to])
            ->orderBy('start_date');

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $events = $query->get()->map(fn($event) => [
            'id'          => $event->id,
            'title'       => $event->title,
            'description' => $event->description ?? null,
            'start_date'  => $event->start_date instanceof \Carbon\Carbon
                ? $event->start_date->toDateString()
                : $event->start_date,
            'end_date'    => $event->end_date instanceof \Carbon\Carbon
                ? $event->end_date->toDateString()
                : ($event->end_date ?? $event->start_date),
            'category'    => $event->category,
            'color'       => $event->color ?? CalendarEvent::CATEGORIES[$event->category]['color'] ?? '#64748b',
            'all_day'     => true,
        ]);

        return $this->success([
            'from'       => $from,
            'to'         => $to,
            'events'     => $events,
            'categories' => array_keys(CalendarEvent::CATEGORIES),
        ]);
    }
}
