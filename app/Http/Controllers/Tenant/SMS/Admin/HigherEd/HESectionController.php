<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\HigherEd;

use App\Http\Controllers\Controller;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\HESection;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\ProgramLevel;
use Illuminate\Http\Request;

class HESectionController extends Controller
{
    public function index(Request $request)
    {
        $programs = Program::where('is_delete', 0)->orderBy('name')->get();
        $sections = collect();
        $filters  = $request->only(['program_id', 'level_id', 'batch_id']);

        $query = HESection::with(['program', 'programLevel', 'batch'])
            ->where('is_delete', 0)
            ->orderBy('program_id')
            ->orderBy('batch_id')
            ->orderBy('program_level_id')
            ->orderBy('name');

        if ($filters['program_id'] ?? null) $query->where('program_id', $filters['program_id']);
        if ($filters['level_id']   ?? null) $query->where('program_level_id', $filters['level_id']);
        if ($filters['batch_id']   ?? null) $query->where('batch_id', $filters['batch_id']);

        $sections = $query->paginate(20)->withQueryString();

        $levels  = ($filters['program_id'] ?? null)
            ? ProgramLevel::where('program_id', $filters['program_id'])->where('status', 1)->orderBy('level_number')->get()
            : collect();

        $batches = ($filters['program_id'] ?? null)
            ? Batch::where('program_id', $filters['program_id'])->where('status', 'active')->orderByDesc('start_year')->get()
            : collect();

        return view('tenant.sms.admin.higher_ed.sections.index', compact(
            'programs', 'sections', 'filters', 'levels', 'batches'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'program_id'       => 'required|exists:programs,id',
            'program_level_id' => 'required|exists:program_levels,id',
            'batch_id'         => 'required|exists:batches,id',
            'name'             => 'required|string|max:80',
            'capacity'         => 'nullable|integer|min:1',
            'description'      => 'nullable|string|max:255',
        ]);

        $exists = HESection::where('program_id', $data['program_id'])
            ->where('program_level_id', $data['program_level_id'])
            ->where('batch_id', $data['batch_id'])
            ->where('name', $data['name'])
            ->where('is_delete', 0)
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'A section with this name already exists for that program level & batch.');
        }

        HESection::create(array_merge($data, ['tenant_id' => tenant('id')]));

        return back()->with('success', 'Section "' . $data['name'] . '" created.');
    }

    public function update(Request $request, HESection $section)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:80',
            'capacity'    => 'nullable|integer|min:1',
            'description' => 'nullable|string|max:255',
        ]);

        $section->update($data);
        return back()->with('success', 'Section updated.');
    }

    public function destroy(HESection $section)
    {
        $section->update(['is_delete' => 1]);
        return back()->with('success', 'Section removed.');
    }

    // Assign a student enrollment to a section
    public function assignStudent(Request $request)
    {
        $request->validate([
            'enrollment_id' => 'required|exists:program_enrollments,id',
            'he_section_id' => 'nullable|exists:he_sections,id',
        ]);

        ProgramEnrollment::where('id', $request->enrollment_id)
            ->update(['he_section_id' => $request->he_section_id ?: null]);

        return back()->with('success', 'Student section assignment updated.');
    }

    // API: get sections for a given program+level+batch
    public function apiSections(Request $request)
    {
        $sections = HESection::where('program_id', $request->program_id)
            ->where('program_level_id', $request->level_id)
            ->where('batch_id', $request->batch_id)
            ->where('is_delete', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'capacity']);

        return response()->json($sections);
    }
}
