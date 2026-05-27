<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\HESection;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramLevel;
use App\Models\User;
use App\Models\WeekModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HETimetableController extends Controller
{
    public function index(Request $request)
    {
        $programs   = Program::where('is_delete', 0)->orderBy('name')->get();
        $teachers   = User::where('user_type', 2)->where('is_delete', 0)->where('status', 1)
            ->orderBy('name')->get(['id', 'name', 'last_name']);
        $weeks      = WeekModel::orderBy('id')->get();
        $classrooms = Classroom::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'type', 'capacity']);

        $filters  = $request->only(['program_id', 'level_id', 'batch_id', 'section_id']);
        $sections = collect();
        $levels   = collect();
        $batches  = collect();
        $timetable= collect();

        if ($filters['program_id'] ?? null) {
            $levels  = ProgramLevel::where('program_id', $filters['program_id'])->where('status', 1)->orderBy('level_number')->get();
            $batches = Batch::where('program_id', $filters['program_id'])->where('status', 'active')->orderByDesc('start_year')->get();
        }

        if (($filters['program_id'] ?? null) && ($filters['level_id'] ?? null) && ($filters['batch_id'] ?? null)) {
            $sections = HESection::where('program_id', $filters['program_id'])
                ->where('program_level_id', $filters['level_id'])
                ->where('batch_id', $filters['batch_id'])
                ->where('is_delete', 0)->orderBy('name')->get();
        }

        if ($filters['section_id'] ?? null) {
            $rows = DB::table('class_subject_timetables as cst')
                ->join('subjects as s', 's.id', '=', 'cst.subject_id')
                ->join('users as t', 't.id', '=', 'cst.teacher_id')
                ->join('weeks as w', 'w.id', '=', 'cst.week_id')
                ->select([
                    'cst.id', 'cst.week_id', 'cst.start_time', 'cst.end_time',
                    'cst.room_number as room', 'cst.lecture_type',
                    'cst.is_combined', 'cst.combine_label', 'cst.combined_sections_count',
                    's.name as subject_name', 's.type as subject_type',
                    DB::raw("TRIM(CONCAT(t.name,' ',COALESCE(t.last_name,''))) as teacher_name"),
                    'w.name as day_name',
                ])
                ->where('cst.he_section_id', $filters['section_id'])
                ->where('cst.timetable_type', 'higher_ed')
                ->where('cst.is_delete', 0)
                ->orderBy('w.id')->orderBy('cst.start_time')
                ->get();

            // Attach combined section names for display
            $ids = $rows->where('is_combined', true)->pluck('id');
            $combinedSectionNames = collect();
            if ($ids->isNotEmpty()) {
                $combinedSectionNames = DB::table('timetable_combined_sections as tcs')
                    ->join('he_sections as hs', 'hs.id', '=', 'tcs.he_section_id')
                    ->whereIn('tcs.timetable_id', $ids)
                    ->select(['tcs.timetable_id', 'hs.name'])
                    ->get()
                    ->groupBy('timetable_id')
                    ->map(fn ($g) => $g->pluck('name')->implode(', '));
            }

            $timetable = $rows->map(function ($e) use ($combinedSectionNames) {
                $e->combined_section_names = $combinedSectionNames->get($e->id, '');
                return $e;
            })->groupBy('day_name');
        }

        $subjects = collect();
        if (($filters['program_id'] ?? null) && ($filters['level_id'] ?? null)) {
            $subjects = \App\Models\Subject::where('program_id', $filters['program_id'])
                ->where('program_level_id', $filters['level_id'])
                ->where('is_delete', 0)->orderBy('name')->get(['id', 'name', 'type', 'credit_hour']);
        }

        // All sections for this program+level+batch (for combined class picker)
        $allSectionsForCombined = collect();
        if (($filters['program_id'] ?? null) && ($filters['level_id'] ?? null) && ($filters['batch_id'] ?? null)) {
            $allSectionsForCombined = $sections;
        }

        return view('tenant.sms.admin.higher_ed.timetable.index', compact(
            'programs', 'teachers', 'weeks', 'filters', 'classrooms',
            'levels', 'batches', 'sections', 'timetable', 'subjects',
            'allSectionsForCombined'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'he_section_id'       => 'required|exists:he_sections,id',
            'extra_section_ids'   => 'nullable|array',
            'extra_section_ids.*' => 'exists:he_sections,id',
            'week_id'             => 'required|exists:weeks,id',
            'subject_id'          => 'required|exists:subjects,id',
            'teacher_id'          => 'required|exists:users,id',
            'start_time'          => 'required|date_format:H:i',
            'end_time'            => 'required|date_format:H:i|after:start_time',
            'classroom_id'        => 'nullable|exists:classrooms,id',
            'room'                => 'nullable|string|max:80',   // fallback free-text
            'lecture_type'        => 'nullable|in:lecture,tutorial,lab,practical,seminar',
            'combine_label'       => 'nullable|string|max:120',
            'skip_conflict'       => 'nullable|boolean',
        ]);

        // Resolve room_number: prefer classroom name if a classroom was picked
        $classroom  = $data['classroom_id']
            ? Classroom::find($data['classroom_id'])
            : null;
        $roomNumber = $classroom ? $classroom->name : ($data['room'] ?? null);

        $extraSections = array_filter($data['extra_section_ids'] ?? []);
        $isCombined    = count($extraSections) > 0;
        $skipConflict  = (bool) ($data['skip_conflict'] ?? false);

        // ── Teacher conflict check (skippable) ───────────────────────────────
        if (! $skipConflict) {
            $teacherConflict = DB::table('class_subject_timetables')
                ->where('teacher_id', $data['teacher_id'])
                ->where('week_id', $data['week_id'])
                ->where('is_delete', 0)
                ->where(function ($q) use ($data) {
                    $q->where('start_time', '<', $data['end_time'])
                      ->where('end_time', '>', $data['start_time']);
                })
                ->exists();

            if ($teacherConflict) {
                return back()->withInput()->with('error',
                    'Teacher already has a class at this time. Check "Allow overlap" if this is a combined/visiting arrangement.'
                );
            }
        }

        // ── Room / classroom conflict check (across ALL timetable types) ─────
        if ($data['classroom_id'] && ! $skipConflict) {
            $roomConflict = DB::table('class_subject_timetables')
                ->where('classroom_id', $data['classroom_id'])
                ->where('week_id', $data['week_id'])
                ->where('is_delete', 0)
                ->where(function ($q) use ($data) {
                    $q->where('start_time', '<', $data['end_time'])
                      ->where('end_time', '>', $data['start_time']);
                })
                ->exists();

            if ($roomConflict) {
                return back()->withInput()->with('error',
                    "Room \"{$classroom->name}\" is already booked at this time (K-12 or HE). Pick a different room or time, or check \"Allow overlap\"."
                );
            }
        }

        $combineLabel = $isCombined
            ? ($data['combine_label'] ?: $this->buildCombineLabel(array_merge([$data['he_section_id']], $extraSections)))
            : null;

        $id = DB::table('class_subject_timetables')->insertGetId([
            'tenant_id'               => tenant('id'),
            'he_section_id'           => $data['he_section_id'],
            'timetable_type'          => 'higher_ed',
            'week_id'                 => $data['week_id'],
            'subject_id'              => $data['subject_id'],
            'teacher_id'              => $data['teacher_id'],
            'start_time'              => $data['start_time'],
            'end_time'                => $data['end_time'],
            'classroom_id'            => $data['classroom_id'] ?? null,
            'room_number'             => $roomNumber,
            'lecture_type'            => $data['lecture_type'] ?? 'lecture',
            'is_combined'             => $isCombined,
            'combine_label'           => $combineLabel,
            'combined_sections_count' => $isCombined ? count($extraSections) + 1 : 1,
            'class_id'                => null,
            'is_delete'               => 0,
            'created_at'              => now(),
            'updated_at'              => now(),
        ]);

        // Record all combined sections in the junction table
        if ($isCombined) {
            $allSections = array_unique(array_merge([$data['he_section_id']], $extraSections));
            foreach ($allSections as $sid) {
                DB::table('timetable_combined_sections')->insertOrIgnore([
                    'tenant_id'     => tenant('id'),
                    'timetable_id'  => $id,
                    'he_section_id' => (int) $sid,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }
        }

        $msg = $isCombined
            ? "Combined lecture added — {$combineLabel}."
            : 'Timetable entry added.';

        return back()->with('success', $msg);
    }

    public function destroy($id)
    {
        DB::table('class_subject_timetables')
            ->where('id', $id)
            ->where('timetable_type', 'higher_ed')
            ->update(['is_delete' => 1, 'updated_at' => now()]);

        DB::table('timetable_combined_sections')->where('timetable_id', $id)->delete();

        return back()->with('success', 'Entry removed.');
    }

    /**
     * AJAX: return teacher's existing schedule for a given day (conflict preview)
     */
    public function teacherSchedule(Request $request)
    {
        $tid = $request->teacher_id;
        $wid = $request->week_id;
        if (! $tid || ! $wid) return response()->json([]);

        $slots = DB::table('class_subject_timetables as cst')
            ->join('subjects as s', 's.id', '=', 'cst.subject_id')
            ->select(['cst.start_time', 'cst.end_time', 's.name as subject_name',
                      'cst.is_combined', 'cst.combine_label', 'cst.lecture_type'])
            ->where('cst.teacher_id', $tid)
            ->where('cst.week_id', $wid)
            ->where('cst.is_delete', 0)
            ->orderBy('cst.start_time')
            ->get();

        return response()->json($slots);
    }

    public function view(Request $request)
    {
        $sectionId = $request->get('section_id');
        $section   = $sectionId ? HESection::with(['program', 'programLevel', 'batch'])->find($sectionId) : null;

        $timetable = collect();
        $weeks     = WeekModel::orderBy('id')->get();

        if ($section) {
            $timetable = DB::table('class_subject_timetables as cst')
                ->join('subjects as s', 's.id', '=', 'cst.subject_id')
                ->join('users as t', 't.id', '=', 'cst.teacher_id')
                ->join('weeks as w', 'w.id', '=', 'cst.week_id')
                ->select([
                    'cst.id', 'cst.week_id', 'cst.start_time', 'cst.end_time',
                    'cst.room_number as room', 'cst.lecture_type',
                    'cst.is_combined', 'cst.combine_label', 'cst.combined_sections_count',
                    's.name as subject_name',
                    DB::raw("TRIM(CONCAT(t.name,' ',COALESCE(t.last_name,''))) as teacher_name"),
                    'w.name as day_name', 'w.id as day_id',
                ])
                ->where('cst.he_section_id', $sectionId)
                ->where('cst.timetable_type', 'higher_ed')
                ->where('cst.is_delete', 0)
                ->orderBy('w.id')->orderBy('cst.start_time')
                ->get()
                ->groupBy('day_name');
        }

        $programs = Program::where('is_delete', 0)->orderBy('name')->get();
        $sections = HESection::with(['program', 'programLevel', 'batch'])->where('is_delete', 0)->get();

        return view('tenant.sms.admin.higher_ed.timetable.view', compact(
            'section', 'timetable', 'weeks', 'programs', 'sections', 'sectionId'
        ));
    }

    // ── Private ───────────────────────────────────────────────────

    private function buildCombineLabel(array $sectionIds): string
    {
        $names = DB::table('he_sections')->whereIn('id', $sectionIds)->pluck('name')->implode(' + ');
        return "Combined: {$names}";
    }
}
