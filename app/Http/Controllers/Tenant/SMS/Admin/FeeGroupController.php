<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel as ClassSection;
use App\Models\FeeGroup;
use App\Models\FeeGroupItem;
use App\Models\FeeType;
use App\Models\HigherEd\Batch;
use App\Models\HigherEd\Program;
use App\Models\HigherEd\ProgramLevel;
use App\Models\User;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeGroupController extends Controller
{
    public function __construct(private FeeService $service) {}

    public function index()
    {
        return view('tenant.sms.admin.fee_group.list', [
            'getRecord' => FeeGroup::getRecord(),
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.fee_group.add', [
            'getFeeTypes' => FeeType::getActive(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'nullable|in:0,1',
        ]);

        // Remap form data: fee_type_ids[] + amounts[id] + due_dates[id] → items[]
        $items = $this->remapItems($request);

        if (empty($items)) {
            return back()->withInput()->withErrors(['items' => 'Please select at least one fee type.']);
        }

        $data = array_merge($request->only(['name', 'description', 'status']), ['items' => $items]);
        $this->service->createFeeGroup($data);

        return redirect(url('admin/fee_group/list'))
            ->with('success', 'Fee group created successfully.');
    }

    public function edit(int $id)
    {
        return view('tenant.sms.admin.fee_group.edit', [
            'getRecord'   => FeeGroup::getSingle($id),
            'getFeeTypes' => FeeType::getActive(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'nullable|in:0,1',
        ]);

        $items = $this->remapItems($request);

        if (empty($items)) {
            return back()->withInput()->withErrors(['items' => 'Please select at least one fee type.']);
        }

        $group = FeeGroup::getSingle($id);
        $data  = array_merge($request->only(['name', 'description', 'status']), ['items' => $items]);
        $this->service->updateFeeGroup($group, $data);

        return redirect(url('admin/fee_group/list'))
            ->with('success', 'Fee group updated successfully.');
    }

    public function destroy(int $id)
    {
        $group = FeeGroup::findOrFail($id);
        $this->service->deleteFeeGroup($group);

        return redirect(url('admin/fee_group/list'))
            ->with('success', 'Fee group deleted.');
    }

    // ── AJAX: group items preview ──────────────────────────────────────────

    public function groupItems(int $id)
    {
        $items = FeeGroupItem::with('feeType')
            ->where('fee_group_id', $id)
            ->get()
            ->map(fn($item) => [
                'fee_type_name' => $item->feeType?->name ?? '—',
                'amount'        => $item->amount,
                'due_date'      => $item->due_date?->toDateString() ?? '—',
            ]);

        return response()->json($items);
    }

    // ── Allocate group to students ─────────────────────────────────────────

    public function allocateForm(Request $request)
    {
        $getClasses   = ClassModel::where('is_delete', 0)->orderBy('name')->get();
        $getFeeGroups = FeeGroup::getActive();

        // Load ALL active K-12 students with class/section IDs for client-side filtering
        $studentsJson = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->where('status', 1)
            ->whereNotNull('class_id')
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'admission_number', 'class_id', 'section_id', 'roll_number', 'gender', 'mobile_number'])
            ->map(fn($s) => [
                'id'    => $s->id,
                'name'  => trim($s->name . ' ' . $s->last_name),
                'num'   => $s->admission_number,
                'cls'   => $s->class_id,
                'sec'   => $s->section_id,
                'roll'  => $s->roll_number,
                'gender' => $s->gender,
                'mobile' => $s->mobile_number,
            ])
            ->values()
            ->toArray();

        // All sections for client-side group-by-class
        $getAllSections = ClassSection::orderBy('name')->get(['id', 'class_id', 'name']);

        // HE data (only passed if feature is enabled)
        $heEnabled  = tenant()->hasFeature('higher_education');
        $hePrograms = collect();
        if ($heEnabled) {
            $hePrograms = Program::where('is_delete', 0)->orderBy('name')->get(['id', 'name', 'degree_level', 'affiliation']);
        }

        return view('tenant.sms.admin.fee_group.allocate', compact(
            'getClasses', 'getFeeGroups', 'studentsJson', 'getAllSections', 'hePrograms', 'heEnabled'
        ));
    }

    /**
     * AJAX: HE students for a given program + batch + level.
     * GET /admin/fee_group/he-students?program_id=&batch_id=&level_id=
     */
    public function heStudents(Request $request)
    {
        $programId = $request->query('program_id');
        $batchId   = $request->query('batch_id');
        $levelId   = $request->query('level_id');

        if (! $programId || ! $batchId) {
            return response()->json([]);
        }

        $query = DB::table('level_enrollments as le')
            ->join('program_enrollments as pe', 'pe.id', '=', 'le.program_enrollment_id')
            ->join('users as u', 'u.id', '=', 'pe.student_id')
            ->join('program_levels as pl', 'pl.id', '=', 'le.program_level_id')
            ->select([
                'u.id',
                DB::raw("TRIM(CONCAT(u.name,' ',COALESCE(u.last_name,''))) as name"),
                'pe.enrollment_number as num',
                'le.symbol_number as symbol',
                'u.gender',
                'u.mobile_number as mobile',
                'pl.label as level_label',
                'le.id as level_enrollment_id',
            ])
            ->where('pe.program_id', $programId)
            ->where('pe.batch_id', $batchId)
            ->where('le.status', 'enrolled')
            ->where('u.is_delete', 0)
            ->where('u.status', 1);

        if ($levelId) {
            $query->where('le.program_level_id', $levelId);
        }

        $students = $query->orderBy('u.name')->get();

        return response()->json($students);
    }

    /**
     * AJAX: batches for a program (used in HE fee allocation filter).
     * GET /admin/fee_group/he-batches?program_id=X
     */
    public function heBatches(Request $request)
    {
        $batches = Batch::where('program_id', $request->query('program_id'))
            ->where('status', 'active')
            ->orderByDesc('start_year')
            ->get(['id', 'name', 'start_year']);

        return response()->json($batches);
    }

    /**
     * AJAX: levels for a program (used in HE fee allocation filter).
     * GET /admin/fee_group/he-levels?program_id=X
     */
    public function heLevels(Request $request)
    {
        $levels = ProgramLevel::where('program_id', $request->query('program_id'))
            ->where('status', 1)
            ->orderBy('level_number')
            ->get(['id', 'label', 'level_number']);

        return response()->json($levels);
    }

    public function allocateStore(Request $request)
    {
        $request->validate([
            'fee_group_id'  => 'required|integer',
            'student_ids'   => 'required|array|min:1',
            'student_ids.*' => 'integer',
        ]);

        $count = $this->service->allocateGroup(
            (int) $request->fee_group_id,
            $request->student_ids
        );

        return redirect(url('admin/fee_group/allocate'))
            ->with('success', "$count fee record(s) assigned successfully.");
    }

    // ── Private helpers ────────────────────────────────────────────────────

    /**
     * Convert form fields (fee_type_ids[], amounts[id], due_dates[id])
     * into the items[] array the FeeService expects.
     */
    private function remapItems(Request $request): array
    {
        $selectedIds = $request->input('fee_type_ids', []);
        $amounts     = $request->input('amounts', []);
        $dueDates    = $request->input('due_dates', []);

        $items = [];
        foreach ($selectedIds as $ftId) {
            $ftId = (int) $ftId;
            if (!$ftId) {
                continue;
            }
            $items[] = [
                'fee_type_id' => $ftId,
                'amount'      => (float) ($amounts[$ftId] ?? 0),
                'due_date'    => $dueDates[$ftId] ?? null,
            ];
        }
        return $items;
    }
}
