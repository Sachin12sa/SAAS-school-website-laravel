<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\ClassSubjectTimetableModel;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\WeekModel;
use App\Services\TimetableConflictService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Auth;
class ClassTimeTableController extends Controller
{
    public function __construct(private TimetableConflictService $conflicts) {}

    public function list(Request $request)
{
    $data['getClass']   = ClassModel::getClass();
    $data['getWeeks']   = WeekModel::getRecord();
    $data['getTeacher'] = $this->activeTeachers($request->week_id ? (int) $request->week_id : null);
    $data['getSection'] = [];
    $data['slotData']   = [];
    $data['subjectOptions'] = collect();
    $data['classrooms'] = Classroom::where('is_active', true)->orderBy('type')->orderBy('name')->get();
    $data['timeSlots'] = TimeSlot::where('is_active', true)
        ->orderByRaw("FIELD(day_type, 'normal', 'friday', 'exam')")
        ->orderBy('sort_order')
        ->orderBy('start_time')
        ->get();

    if (!empty($request->class_id)) {
        $data['getSection'] = ClassSectionModel::getSectionsByClass($request->class_id);
        $data['subjectOptions'] = ClassSubjectModel::mySubject($request->class_id, $request->section_id);
    }

    if (!empty($request->class_id) && !empty($request->week_id)) {
        $data['slotData'] = $this->scheduleRows($request->class_id, $request->section_id, $request->week_id);
    }

    $data['header_title'] = 'Class Timetable';
    return view('tenant.sms.admin.class_timetable.list', $data);
}

    // ================= AJAX: Get sections for a class =================

    public function getSections(Request $request)
{
    $sections = ClassSectionModel::getSectionsByClass($request->class_id);
    $html     = '<option value="">— Select Section —</option>';
    foreach ($sections as $sec) {
        $html .= '<option value="' . $sec->id . '">Section ' . $sec->name . '</option>';
    }
    return response()->json([
        'section_html' => $html,
        'sections'     => $sections,   // ← add this so JS knows if empty
    ]);
}

    // ================= AJAX: Get slot data (class + section + week) =================
    // Used when week day is selected — returns all subjects with existing times

    public function getSlot(Request $request)
{
    $subjects = ClassSubjectModel::mySubject($request->class_id, $request->section_id);

    if ($subjects->isEmpty()) {
        return response()->json([
            'success' => false,
            'message' => 'No subjects assigned to this class or section.',
            'rows' => [],
            'subjects' => [],
        ]);
    }

    return response()->json([
        'success' => true,
        'rows' => $this->scheduleRows($request->class_id, $request->section_id, $request->week_id),
        'subjects' => $subjects->map(fn ($subject) => [
            'id' => $subject->subject_id,
            'name' => $subject->subject_name,
        ])->values(),
    ]);
}

    // ================= AJAX: Legacy get_subject (kept for other pages) =================

    public function get_subject(Request $request)
    {
        $subjects = ClassSubjectModel::mySubject($request->class_id,$request->section_id);
        $html     = '<option value="">— Select Subject —</option>';
        foreach ($subjects as $s) {
            $html .= '<option value="' . $s->subject_id . '">' . $s->subject_name . '</option>';
        }
        return response()->json(['subject_html' => $html]);
    }

    // ================= INSERT / UPDATE =================
    // Saves the period rows the admin explicitly added for one class + section + week day.

public function insert_update(Request $request)
{
    $request->validate([
        'class_id'       => 'required|integer',
        'week_id'        => 'required|integer',
        'timetable'      => 'required|array',
        'copy_to_days'   => 'nullable|array',
        'copy_to_days.*' => 'integer|exists:weeks,id',
    ]);

    $sectionId = $this->sectionId($request->section_id);

    // Save the selected day, plus any other days the admin chose to copy to.
    // Each day is its own week_id; the same section is used for all of them.
    $weekIds = collect([(int) $request->week_id])
        ->merge(collect($request->input('copy_to_days', []))->map(fn ($id) => (int) $id))
        ->filter()
        ->unique()
        ->values()
        ->all();

    if (tenant()?->hasFeature('timetable_conflicts')) {
        $errors = [];
        foreach ($weekIds as $weekId) {
            $errors = array_merge($errors, $this->conflicts->validateRows(
                (int) $request->class_id,
                $sectionId,
                $weekId,
                $request->timetable
            ));
        }

        if ($errors) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Please fix the timetable conflicts before saving.',
                    'errors' => ['timetable' => array_values(array_unique($errors))],
                ], 422);
            }

            return back()->withInput()->with('error', implode(' ', array_values(array_unique($errors))));
        }
    }

    try {
        $saved = 0;
        DB::transaction(function () use ($request, $sectionId, $weekIds, &$saved) {
            foreach ($weekIds as $weekId) {
                $saved += $this->replaceScheduleRows(
                    (int) $request->class_id,
                    $sectionId,
                    $weekId,
                    $request->timetable
                );
            }
        });
    } catch (\Throwable $e) {
        report($e);

        $reason = 'Could not save the timetable: '.$e->getMessage();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $reason,
                'errors' => ['timetable' => [$reason]],
            ], 422);
        }

        return back()->withInput()->with('error', $reason);
    }

    if ($saved === 0) {
        $reason = 'Nothing was saved. Every row was empty or skipped — each teaching period needs a subject, a start time and an end time (breaks need a title).';

        if ($request->expectsJson()) {
            return response()->json(['message' => $reason, 'errors' => ['timetable' => [$reason]]], 422);
        }

        return back()->withInput()->with('error', $reason);
    }

    $dayCount = count($weekIds);
    $perDay = (int) round($saved / max($dayCount, 1));
    $message = "Timetable saved — {$perDay} period(s) scheduled.";
    if ($dayCount > 1) {
        $otherDays = $dayCount - 1;
        $message .= " Also copied to {$otherDays} other day(s).";
    }

    if ($request->expectsJson()) {
        return response()->json([
            'message' => $message,
            'redirect' => route('admin.class-timetables.index') . '?' . http_build_query([
                'class_id'   => $request->class_id,
                'section_id' => $request->section_id,
                'week_id'    => $request->week_id,
            ]),
        ]);
    }

    return redirect(route('admin.class-timetables.index') . '?' . http_build_query([
        'class_id'   => $request->class_id,
        'section_id' => $request->section_id,
        'week_id'    => $request->week_id,
    ]))->with('success', $message);
}

    private function scheduleRows($classId, $sectionId, $weekId): array
    {
        $resolvedSectionId = $this->sectionId($sectionId);

        return ClassSubjectTimetableModel::select(
                'class_subject_timetables.*',
                'subjects.name as subject_name'
            )
            ->leftJoin('subjects', 'subjects.id', '=', 'class_subject_timetables.subject_id')
            ->where('class_subject_timetables.class_id', $classId)
            ->where('class_subject_timetables.week_id', $weekId)
            ->when($resolvedSectionId, fn ($q) => $q->where('class_subject_timetables.section_id', $resolvedSectionId), fn ($q) => $q->whereNull('class_subject_timetables.section_id'))
            ->orderBy('class_subject_timetables.start_time')
            ->orderBy('class_subject_timetables.id')
            ->get()
            ->map(fn ($row) => [
                'subject_id' => $row->subject_id,
                'subject_name' => $row->is_break ? 'Break' : ($row->subject_name ?? ''),
                'teacher_id' => $row->teacher_id,
                'start_time' => $row->start_time,
                'end_time' => $row->end_time,
                'room_number' => $row->room_number,
                'classroom_id' => $row->classroom_id,
                'time_slot_id' => $row->time_slot_id,
                'is_break' => (int) $row->is_break,
                'title' => $row->title ?: ($row->is_break ? 'Break' : ''),
            ])
            ->all();
    }

    private function replaceScheduleRows(int $classId, ?int $sectionId, int $weekId, array $rows): int
    {
        ClassSubjectTimetableModel::where('class_id', $classId)
            ->where('week_id', $weekId)
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId), fn ($q) => $q->whereNull('section_id'))
            ->delete();

        $saved = 0;
        foreach ($rows as $row) {
            $isBreak = !empty($row['is_break']);
            if (! $isBreak && empty($row['subject_id'])) {
                continue;
            }

            if (empty($row['start_time']) || empty($row['end_time'])) {
                continue;
            }

            ClassSubjectTimetableModel::create([
                'class_id' => $classId,
                'section_id' => $sectionId,
                'subject_id' => $isBreak ? null : $row['subject_id'],
                'teacher_id' => $isBreak ? null : ($row['teacher_id'] ?? null),
                'week_id' => $weekId,
                'time_slot_id' => $row['time_slot_id'] ?? null,
                'classroom_id' => $isBreak ? null : ($row['classroom_id'] ?? null),
                'start_time' => $row['start_time'],
                'end_time' => $row['end_time'],
                'room_number' => trim($row['room_number'] ?? ''),
                'is_break' => $isBreak ? 1 : 0,
                'title' => $isBreak ? trim($row['title'] ?? 'Break') : null,
            ]);
            $saved++;
        }

        return $saved;
    }

    private function sectionId($sectionId): ?int
    {
        return (!empty($sectionId) && $sectionId != '0') ? (int) $sectionId : null;
    }

    public function teacherSchedule(Request $request)
    {
        $teacherId = $request->teacher_id ? (int) $request->teacher_id : null;
        $weeks     = WeekModel::getRecord();
        $teachers  = $this->activeTeachers();

        $slots = $teacherId ? $this->teacherSlots($teacherId) : collect();
        $grid  = $this->buildTeacherGrid($slots, $weeks);

        return view('tenant.sms.admin.class_timetable.teacher', [
            'getTeacher'      => $teachers,
            'getWeeks'        => $weeks,
            'slots'           => $slots,
            'timeRows'        => $grid['rows'],
            'grid'            => $grid['cells'],
            'summary'         => $grid['summary'],
            'selectedTeacher' => $teacherId ? $teachers->firstWhere('id', $teacherId) : null,
        ]);
    }

    /**
     * Export one teacher's weekly timetable. CSV / Excel reuse the shared
     * ExportHelper (flat table); PDF gets a dedicated landscape grid view.
     */
    public function exportTeacherTimetable(Request $request)
    {
        $teacherId = (int) $request->teacher_id;
        abort_unless($teacherId, 404);

        $teacher  = User::find($teacherId);
        $slots    = $this->teacherSlots($teacherId);
        $name     = $teacher ? trim($teacher->name.' '.$teacher->last_name) : 'teacher';
        $filename = 'timetable-'.\Illuminate\Support\Str::slug($name ?: 'teacher');
        $format   = strtolower($request->get('format', 'csv'));

        if ($format === 'pdf') {
            $weeks = WeekModel::getRecord();
            $grid  = $this->buildTeacherGrid($slots, $weeks);

            return \Barryvdh\DomPDF\Facade\Pdf::loadView('tenant.sms.admin.class_timetable.teacher_pdf', [
                'teacher'  => $teacher,
                'weeks'    => $weeks,
                'timeRows' => $grid['rows'],
                'grid'     => $grid['cells'],
                'summary'  => $grid['summary'],
                'school'   => tenant()?->data['name'] ?? 'School',
                'date'     => now()->format('d M Y, h:i A'),
            ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        $columns = ['Day', 'Start', 'End', 'Subject', 'Class', 'Section', 'Room'];
        $rows = $slots->map(fn ($s) => [
            $s->week_name,
            \Carbon\Carbon::parse($s->start_time)->format('h:i A'),
            \Carbon\Carbon::parse($s->end_time)->format('h:i A'),
            $s->subject_name,
            $s->class_name,
            $s->section_name ? 'Section '.$s->section_name : '—',
            $s->room_number ?: '—',
        ])->values();

        return \App\Helpers\ExportHelper::download($rows, $columns, $filename, $format);
    }

    /** Flat collection of one teacher's teaching slots (no breaks), ordered day → time. */
    private function teacherSlots(int $teacherId)
    {
        return ClassSubjectTimetableModel::select(
                'class_subject_timetables.*',
                'subjects.name as subject_name',
                'classes.name as class_name',
                'class_sections.name as section_name',
                'weeks.name as week_name',
                'weeks.sort_order as week_sort'
            )
            ->join('subjects', 'subjects.id', '=', 'class_subject_timetables.subject_id')
            ->join('classes', 'classes.id', '=', 'class_subject_timetables.class_id')
            ->leftJoin('class_sections', 'class_sections.id', '=', 'class_subject_timetables.section_id')
            ->join('weeks', 'weeks.id', '=', 'class_subject_timetables.week_id')
            ->where('class_subject_timetables.teacher_id', $teacherId)
            ->where('class_subject_timetables.is_break', 0)
            ->orderBy('weeks.sort_order')
            ->orderBy('class_subject_timetables.start_time')
            ->get();
    }

    /**
     * Turn flat slots into a day×time grid plus summary stats, shared by the
     * on-screen view and the PDF export.
     *   rows  = [['key','start','end'], …] unique time bands, sorted
     *   cells = [timeKey][week_id] = [slot, …]
     */
    private function buildTeacherGrid($slots, $weeks): array
    {
        $rows = [];
        $cells = [];

        foreach ($slots as $s) {
            $start = substr((string) $s->start_time, 0, 5);
            $end   = substr((string) $s->end_time, 0, 5);
            $key   = $start.'-'.$end;
            $rows[$key] = ['key' => $key, 'start' => $start, 'end' => $end];
            $cells[$key][$s->week_id][] = $s;
        }

        uasort($rows, fn ($a, $b) => strcmp($a['start'], $b['start']));

        $minutes = $slots->sum(function ($s) {
            return max(0, (strtotime($s->end_time) - strtotime($s->start_time)) / 60);
        });

        $byDay = $slots->groupBy('week_id')->map->count();
        $busiestWeekId = $byDay->sortDesc()->keys()->first();

        $summary = [
            'periods'     => $slots->count(),
            'minutes'     => (int) $minutes,
            'subjects'    => $slots->pluck('subject_name')->filter()->unique()->count(),
            'classes'     => $slots->map(fn ($s) => $s->class_name.'|'.$s->section_name)->unique()->count(),
            'days_active' => $byDay->count(),
            'busiest_day' => $busiestWeekId ? optional($weeks->firstWhere('id', $busiestWeekId))->name : null,
        ];

        return ['rows' => array_values($rows), 'cells' => $cells, 'summary' => $summary];
    }

    private function activeTeachers(?int $weekId = null)
    {
        $teachers = User::with([
                'activeStaffContract',
                'staffAvailabilities' => fn ($q) => $weekId ? $q->where('week_id', $weekId) : $q,
            ])
            ->where('user_type', 2)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $minutes = ClassSubjectTimetableModel::where('is_break', 0)
            ->whereNotNull('teacher_id')
            ->select('teacher_id', DB::raw('SUM(TIMESTAMPDIFF(MINUTE, start_time, end_time)) as assigned_minutes'), DB::raw('COUNT(*) as assigned_periods'))
            ->groupBy('teacher_id')
            ->get()
            ->keyBy('teacher_id');

        return $teachers->each(function ($teacher) use ($minutes) {
            $load = $minutes->get($teacher->id);
            $availability = $teacher->staffAvailabilities->first();

            $teacher->setAttribute('assigned_minutes', (int) ($load->assigned_minutes ?? 0));
            $teacher->setAttribute('assigned_periods', (int) ($load->assigned_periods ?? 0));
            $teacher->setAttribute('availability_is_set', (bool) $availability);
            $teacher->setAttribute('availability_is_available', $availability ? (bool) $availability->is_available : null);
            $teacher->setAttribute('availability_start_time', $availability?->start_time ? substr($availability->start_time, 0, 5) : null);
            $teacher->setAttribute('availability_end_time', $availability?->end_time ? substr($availability->end_time, 0, 5) : null);
            $teacher->setAttribute('availability_max_periods', $availability?->max_periods_per_day);
        });
    }

    // ================= STUDENT TIMETABLE =================

    public function myTimetable()
    {
        $user      = Auth::user();
        $classId   = (int) $user->class_id;
        $sectionId = $user->section_id ? (int) $user->section_id : null;
        $today     = strtolower(date('l'));

        // ── Single query: all slots for this student's class/section ──────────
        // JOIN subjects to filter out inactive ones (status=0 means Active in this codebase).
        // NULL section_id handled via when() so we don't do "section_id = NULL".
        $allSlots = ClassSubjectTimetableModel::select(
                'class_subject_timetables.*',
                'subjects.name as subject_name',
                'weeks.name    as week_name',
                'weeks.id      as week_id_val',
            )
            ->join('subjects', function ($join) {
                $join->on('subjects.id', '=', 'class_subject_timetables.subject_id')
                     ->where('subjects.status',    0)   // 0 = Active
                     ->where('subjects.is_delete', 0);
            })
            ->join('weeks', 'weeks.id', '=', 'class_subject_timetables.week_id')
            ->where('class_subject_timetables.class_id', $classId)
            ->where('class_subject_timetables.is_break', 0)
            ->when($sectionId,
                fn ($q) => $q->where('class_subject_timetables.section_id', $sectionId),
                fn ($q) => $q->whereNull('class_subject_timetables.section_id')
            )
            ->orderBy('class_subject_timetables.start_time')
            ->get()
            ->groupBy('week_id_val');

        // ── Build result grouped by ordered weeks ─────────────────────────────
        $weeks  = WeekModel::getRecord();
        $result = [];
        foreach ($weeks as $week) {
            $weekSlots = $allSlots->get($week->id, collect());
            $result[] = [
                'week_name' => $week->name,
                'is_today'  => strtolower($week->name) === $today,
                'slots'     => $weekSlots->map(fn ($row) => [
                    'subject_name' => $row->subject_name,
                    'start_time'   => $row->start_time,
                    'end_time'     => $row->end_time,
                    'room_number'  => $row->room_number,
                ])->values()->all(),
            ];
        }

        return view('tenant.sms.student.my_timetable', [
            'getRecord'    => $result,
            'header_title' => 'My Timetable',
        ]);
    }

    // ================= TEACHER TIMETABLE =================

    public function myTimetableTeacher($class_id, $section_id, $subject_id)
    {
       
        $data['getClass']   = ClassModel::getSingle($class_id);
        $data['getSection'] = ClassSectionModel::getSingle($section_id);
        $data['getSubject'] = Subject::getSingle($subject_id);

        $weeks     = WeekModel::getRecord();
        $timetable = ClassSubjectTimetableModel::where([
            'class_id'   => $class_id,
            'section_id' => $section_id,
            'subject_id' => $subject_id,
        ])->get();

        $result = [];
        foreach ($weeks as $week) {
            $row   = ['week_name' => $week->name, 'start_time' => '', 'end_time' => '', 'room_number' => ''];
            $match = $timetable->where('week_id', $week->id)->first();
            if ($match) {
                $row['start_time']  = $match->start_time;
                $row['end_time']    = $match->end_time;
                $row['room_number'] = $match->room_number;
            }
            $result[] = $row;
        }

        $data['weeks']        = $result;
        $data['header_title'] = 'My TimeTable';
        return view('tenant.sms.admin.class_timetable.teacher', $data);
    }

    // ================= PARENT TIMETABLE =================

    public function myTimetableParent($class_id, $subject_id, $student_id, $section_id)
    {
        $data['getUser']    = User::getSingle($student_id);
        $data['getClass']   = ClassModel::getSingle($class_id);
        $data['getSection'] = ClassSectionModel::getSingle($section_id);
        $data['getSubject'] = Subject::getSingle($subject_id);

        $weeks     = WeekModel::getRecord();
        $timetable = ClassSubjectTimetableModel::where([
            'class_id'   => $class_id,
            'section_id' => $section_id,
            'subject_id' => $subject_id,
        ])->get();

        $result = [];
        foreach ($weeks as $week) {
            $row   = ['week_name' => $week->name, 'start_time' => '', 'end_time' => '', 'room_number' => ''];
            $match = $timetable->where('week_id', $week->id)->first();
            if ($match) {
                $row['start_time']  = $match->start_time;
                $row['end_time']    = $match->end_time;
                $row['room_number'] = $match->room_number;
            }
            $result[] = $row;
        }

        $data['weeks']        = $result;
        $data['header_title'] = 'My TimeTable';
        return view('tenant.sms.parent.my_timetable', $data);
    }
}
