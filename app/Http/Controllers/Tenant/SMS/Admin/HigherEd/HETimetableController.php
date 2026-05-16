<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\ClassSubjectTimetableModel;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\HESection;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramLevel;
use App\Models\User;
use App\Models\WeekModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HETimetableController extends Controller
{
    public function index(Request $request)
    {
        $programs = Program::where('is_delete', 0)->orderBy('name')->get();
        $teachers = User::where('user_type', 2)->where('is_delete', 0)->where('status', 1)->orderBy('name')->get(['id', 'name', 'last_name']);
        $weeks    = WeekModel::orderBy('id')->get();

        $filters   = $request->only(['program_id', 'level_id', 'batch_id', 'section_id']);
        $sections  = collect();
        $levels    = collect();
        $batches   = collect();
        $timetable = collect();

        if ($filters['program_id'] ?? null) {
            $levels  = ProgramLevel::where('program_id', $filters['program_id'])->where('status', 1)->orderBy('level_number')->get();
            $batches = Batch::where('program_id', $filters['program_id'])->where('status', 'active')->orderByDesc('start_year')->get();
        }

        if (($filters['program_id'] ?? null) && ($filters['level_id'] ?? null) && ($filters['batch_id'] ?? null)) {
            $sections = HESection::where('program_id', $filters['program_id'])
                ->where('program_level_id', $filters['level_id'])
                ->where('batch_id', $filters['batch_id'])
                ->where('is_delete', 0)
                ->orderBy('name')
                ->get();
        }

        if ($filters['section_id'] ?? null) {
            $timetable = DB::table('class_subject_timetables as cst')
                ->join('subjects as s', 's.id', '=', 'cst.subject_id')
                ->join('users as t', 't.id', '=', 'cst.teacher_id')
                ->join('weeks as w', 'w.id', '=', 'cst.week_id')
                ->select([
                    'cst.id', 'cst.week_id', 'cst.start_time', 'cst.end_time', 'cst.room',
                    's.name as subject_name', 's.type as subject_type',
                    DB::raw("TRIM(CONCAT(t.name,' ',COALESCE(t.last_name,''))) as teacher_name"),
                    'w.name as day_name',
                ])
                ->where('cst.he_section_id', $filters['section_id'])
                ->where('cst.timetable_type', 'higher_ed')
                ->where('cst.is_delete', 0)
                ->orderBy('w.id')
                ->orderBy('cst.start_time')
                ->get()
                ->groupBy('day_name');
        }

        // Subjects for the selected program level
        $subjects = collect();
        if (($filters['program_id'] ?? null) && ($filters['level_id'] ?? null)) {
            $subjects = \App\Models\Subject::where('program_id', $filters['program_id'])
                ->where('program_level_id', $filters['level_id'])
                ->where('is_delete', 0)
                ->orderBy('name')
                ->get(['id', 'name', 'type']);
        }

        return view('tenant.sms.admin.higher_ed.timetable.index', compact(
            'programs', 'teachers', 'weeks', 'filters',
            'levels', 'batches', 'sections', 'timetable', 'subjects'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'he_section_id' => 'required|exists:he_sections,id',
            'week_id'       => 'required|exists:weeks,id',
            'subject_id'    => 'required|exists:subjects,id',
            'teacher_id'    => 'required|exists:users,id',
            'start_time'    => 'required|date_format:H:i',
            'end_time'      => 'required|date_format:H:i|after:start_time',
            'room'          => 'nullable|string|max:80',
        ]);

        $section = HESection::findOrFail($data['he_section_id']);

        // Conflict check: same teacher same day same time
        $conflict = DB::table('class_subject_timetables')
            ->where('teacher_id', $data['teacher_id'])
            ->where('week_id', $data['week_id'])
            ->where('is_delete', 0)
            ->where(function ($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                  ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']]);
            })
            ->exists();

        if ($conflict) {
            return back()->withInput()->with('error', 'Teacher already has a class at this time.');
        }

        DB::table('class_subject_timetables')->insert([
            'tenant_id'      => tenant('id'),
            'he_section_id'  => $data['he_section_id'],
            'timetable_type' => 'higher_ed',
            'week_id'        => $data['week_id'],
            'subject_id'     => $data['subject_id'],
            'teacher_id'     => $data['teacher_id'],
            'start_time'     => $data['start_time'],
            'end_time'       => $data['end_time'],
            'room'           => $data['room'] ?? null,
            'class_id'       => 0,
            'is_delete'      => 0,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return back()->with('success', 'Timetable entry added.');
    }

    public function destroy($id)
    {
        DB::table('class_subject_timetables')
            ->where('id', $id)
            ->where('timetable_type', 'higher_ed')
            ->update(['is_delete' => 1, 'updated_at' => now()]);

        return back()->with('success', 'Entry removed.');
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
                    'cst.id', 'cst.week_id', 'cst.start_time', 'cst.end_time', 'cst.room',
                    's.name as subject_name',
                    DB::raw("TRIM(CONCAT(t.name,' ',COALESCE(t.last_name,''))) as teacher_name"),
                    'w.name as day_name', 'w.id as day_id',
                ])
                ->where('cst.he_section_id', $sectionId)
                ->where('cst.timetable_type', 'higher_ed')
                ->where('cst.is_delete', 0)
                ->orderBy('w.id')
                ->orderBy('cst.start_time')
                ->get()
                ->groupBy('day_name');
        }

        $programs = Program::where('is_delete', 0)->orderBy('name')->get();
        $sections = HESection::with(['program', 'programLevel', 'batch'])->where('is_delete', 0)->get();

        return view('tenant.sms.admin.higher_ed.timetable.view', compact(
            'section', 'timetable', 'weeks', 'programs', 'sections', 'sectionId'
        ));
    }
}
