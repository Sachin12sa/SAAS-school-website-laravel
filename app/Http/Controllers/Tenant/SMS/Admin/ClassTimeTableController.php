<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel;
use App\Models\ClassSubjectModel;
use App\Models\ClassSubjectTimetableModel;
use App\Models\Subject;
use App\Models\User;
use App\Models\WeekModel;
use Illuminate\Http\Request;
use Auth;
class ClassTimeTableController extends Controller
{
    public function list(Request $request)
{
    $data['getClass']   = ClassModel::getClass();
    $data['getWeeks']   = WeekModel::getRecord();
    $data['getTeacher'] = $this->activeTeachers();
    $data['getSection'] = [];
    $data['slotData']   = [];
    $data['subjectOptions'] = collect();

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
        'class_id'  => 'required|integer',
        'week_id'   => 'required|integer',
        'timetable' => 'required|array',
    ]);

    $sectionIds = $this->targetSectionIds(
        (int) $request->class_id,
        $request->section_id,
        $request->boolean('apply_all_sections')
    );

    $saved = 0;
    foreach ($sectionIds as $sectionId) {
        $saved += $this->replaceScheduleRows(
            (int) $request->class_id,
            $sectionId,
            (int) $request->week_id,
            $request->timetable
        );
    }

    $message = "Timetable saved — {$saved} period(s) scheduled.";
    if ($request->boolean('apply_all_sections') && count($sectionIds) > 1) {
        $message .= ' Applied to all sections.';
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

    private function targetSectionIds(int $classId, $sectionId, bool $applyAllSections): array
    {
        $sections = ClassSectionModel::getSectionsByClass($classId);
        if ($applyAllSections && $sections->isNotEmpty()) {
            return $sections->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return [$this->sectionId($sectionId)];
    }

    private function sectionId($sectionId): ?int
    {
        return (!empty($sectionId) && $sectionId != '0') ? (int) $sectionId : null;
    }

    public function teacherSchedule(Request $request)
    {
        $teacherId = $request->teacher_id;
        $weeks = WeekModel::getRecord();
        $teachers = $this->activeTeachers();
        $records = collect();

        if ($teacherId) {
            $records = ClassSubjectTimetableModel::select(
                    'class_subject_timetables.*',
                    'subjects.name as subject_name',
                    'classes.name as class_name',
                    'class_sections.name as section_name',
                    'weeks.name as week_name'
                )
                ->join('subjects', 'subjects.id', '=', 'class_subject_timetables.subject_id')
                ->join('classes', 'classes.id', '=', 'class_subject_timetables.class_id')
                ->leftJoin('class_sections', 'class_sections.id', '=', 'class_subject_timetables.section_id')
                ->join('weeks', 'weeks.id', '=', 'class_subject_timetables.week_id')
                ->where('class_subject_timetables.teacher_id', $teacherId)
                ->where('class_subject_timetables.is_break', 0)
                ->orderBy('weeks.sort_order')
                ->orderBy('class_subject_timetables.start_time')
                ->get()
                ->groupBy('week_name');
        }

        return view('tenant.sms.admin.class_timetable.teacher', [
            'getTeacher' => $teachers,
            'getWeeks' => $weeks,
            'getRecord' => $records,
            'selectedTeacher' => $teacherId ? $teachers->firstWhere('id', (int) $teacherId) : null,
        ]);
    }

    private function activeTeachers()
    {
        return User::where('user_type', 2)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->orderBy('name')
            ->get();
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
