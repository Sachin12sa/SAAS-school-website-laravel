<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\FeeType;
use App\Models\Finance\DiscountRegistry;
use App\Models\Finance\StudentDiscount;
use App\Models\User;
use App\Services\Finance\DiscountService;
use Illuminate\Http\Request;

class DiscountController extends Controller
{
    public function __construct(private DiscountService $service) {}

    public function index()
    {
        $discounts = DiscountRegistry::withCount(['studentDiscounts' => fn ($q) => $q->activeAssignments()])
            ->orderByDesc('created_at')
            ->get();

        return view('tenant.sms.admin.finance.discounts.index', compact('discounts'));
    }

    public function create()
    {
        $feeTypes = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();

        return view('tenant.sms.admin.finance.discounts.create_edit', [
            'discount' => null,
            'feeTypes' => $feeTypes,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'discount_category' => 'required|in:scholarship,waiver,sibling,staff_child,other',
            'value_type' => 'required|in:flat,percent',
            'value' => 'required|numeric|min:0',
            'scope' => 'required|in:global,fee_type_specific',
            'applicable_fee_type_ids' => 'nullable|array',
            'applicable_fee_type_ids.*' => 'exists:fee_types,id',
            'combination_rule' => 'required|in:stackable,highest_only,exclusive',
            'priority' => 'nullable|integer|min:0',
            'max_cap_amount' => 'nullable|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'notes' => 'nullable|string',
        ]);

        if ($data['scope'] === 'global') {
            $data['applicable_fee_type_ids'] = null;
        }

        $data['created_by'] = auth()->id();

        DiscountRegistry::create($data);

        return redirect()->route('admin.finance.discounts.index')
            ->with('success', 'Discount created successfully.');
    }

    public function edit(DiscountRegistry $discount)
    {
        $feeTypes = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();

        return view('tenant.sms.admin.finance.discounts.create_edit', compact('discount', 'feeTypes'));
    }

    public function update(Request $request, DiscountRegistry $discount)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'discount_category' => 'required|in:scholarship,waiver,sibling,staff_child,other',
            'value_type' => 'required|in:flat,percent',
            'value' => 'required|numeric|min:0',
            'scope' => 'required|in:global,fee_type_specific',
            'applicable_fee_type_ids' => 'nullable|array',
            'applicable_fee_type_ids.*' => 'exists:fee_types,id',
            'combination_rule' => 'required|in:stackable,highest_only,exclusive',
            'priority' => 'nullable|integer|min:0',
            'max_cap_amount' => 'nullable|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        if ($data['scope'] === 'global') {
            $data['applicable_fee_type_ids'] = null;
        }

        $data['is_active'] = $request->boolean('is_active');

        $discount->update($data);

        return redirect()->route('admin.finance.discounts.index')
            ->with('success', 'Discount updated.');
    }

    public function destroy(DiscountRegistry $discount)
    {
        if ($discount->studentDiscounts()->activeAssignments()->exists()) {
            return back()->with('error', 'Cannot delete a discount with active student assignments. Revoke assignments first.');
        }

        $discount->delete();

        return redirect()->route('admin.finance.discounts.index')
            ->with('success', 'Discount deleted.');
    }

    // ── Student Assignment ────────────────────────────────────────────

    public function assignForm(DiscountRegistry $discount)
    {
        $classes = ClassModel::getClass();

        $assignedStudentIds = $discount->studentDiscounts()
            ->activeAssignments()
            ->pluck('student_id')
            ->toArray();

        // Load active assignments with student details for the right panel
        $activeAssignments = $discount->studentDiscounts()
            ->activeAssignments()
            ->with('student:id,name,admission_number,class_id')
            ->get();

        return view('tenant.sms.admin.finance.discounts.assign', compact(
            'discount', 'classes', 'assignedStudentIds', 'activeAssignments'
        ));
    }

    public function assignStudents(Request $request, DiscountRegistry $discount)
    {
        $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:users,id',
            'notes' => 'nullable|string',
        ]);

        $count = $this->service->assignToStudents(
            $discount->id,
            $request->input('student_ids'),
            $request->input('notes'),
        );

        return redirect()->route('admin.finance.discounts.assign', $discount)
            ->with('success', "{$count} student(s) assigned.");
    }

    public function revokeAssignment(StudentDiscount $assignment)
    {
        $this->service->revokeAssignment($assignment->id);

        return back()->with('success', 'Discount assignment revoked.');
    }

    // ── AJAX for student list by class ────────────────────────────────

    public function studentsByClass(Request $request)
    {
        $classId = $request->input('class_id');

        $students = User::where('user_type', 3)
            ->where('class_id', $classId)
            ->where('is_delete', 0)
            ->select('id', 'name', 'admission_number')
            ->orderBy('name')
            ->get();

        return response()->json($students);
    }
}
