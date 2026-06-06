<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\TimetablePattern;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimetablePatternBuilderController extends Controller
{
    public function index()
    {
        return view('tenant.sms.admin.builders.timetable_patterns', [
            'patterns' => TimetablePattern::latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        TimetablePattern::create($this->validated($request) + ['created_by' => auth()->id()]);
        return back()->with('success', 'Timetable pattern created.');
    }

    public function update(Request $request, TimetablePattern $pattern)
    {
        $pattern->update($this->validated($request));
        return back()->with('success', 'Timetable pattern updated.');
    }

    public function destroy(TimetablePattern $pattern)
    {
        $pattern->delete();
        return back()->with('success', 'Timetable pattern deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'        => 'required|string|max:120',
            'day_type'    => ['required', Rule::in(['normal', 'friday', 'half_day', 'exam'])],
            'description' => 'nullable|string',
            'slots_json'  => 'required|string',
            'is_active'   => 'nullable|boolean',
        ]);

        $rawSlots = json_decode($data['slots_json'], true);
        abort_unless(is_array($rawSlots) && count($rawSlots) > 0, 422, 'Add at least one slot.');

        $errors = [];
        $slots  = collect($rawSlots)->map(function ($slot, $idx) use (&$errors) {
            $name  = trim((string) ($slot['name']       ?? ''));
            $start = trim((string) ($slot['start_time'] ?? ''));
            $end   = trim((string) ($slot['end_time']   ?? ''));

            if (! $name || ! $start || ! $end) return null;

            // BUG FIX: validate end_time > start_time
            if ($end <= $start) {
                $errors[] = "Slot \"$name\": end time ({$end}) must be after start time ({$start}).";
            }

            return [
                'name'       => $name,
                'start_time' => $start,
                'end_time'   => $end,
                'is_break'   => (bool) ($slot['is_break'] ?? false),
            ];
        })->filter()->values()->all();

        if (! empty($errors)) {
            abort(422, implode(' ', $errors));
        }

        abort_unless(count($slots) > 0, 422, 'Add at least one complete slot (name + start + end time).');

        unset($data['slots_json']);
        $data['slots']     = $slots;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
