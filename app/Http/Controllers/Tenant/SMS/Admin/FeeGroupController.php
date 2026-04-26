<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSectionModel as ClassSection;
use App\Models\FeeGroup;
use App\Models\FeeGroupItem;
use App\Models\FeeType;
use App\Models\User;
use App\Services\FeeService;
use Illuminate\Http\Request;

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

        // Load ALL active students with class/section IDs for client-side filtering
        $studentsJson = User::where('user_type', 3)
            ->where('is_delete', 0)
            ->where('status', 1)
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

        return view('tenant.sms.admin.fee_group.allocate', compact(
            'getClasses', 'getFeeGroups', 'studentsJson', 'getAllSections'
        ));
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
