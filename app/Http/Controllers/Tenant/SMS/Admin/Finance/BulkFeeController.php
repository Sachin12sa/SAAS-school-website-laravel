<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Services\Finance\BulkFeeService;
use Illuminate\Http\Request;

class BulkFeeController extends Controller
{
    public function __construct(private BulkFeeService $service) {}

    /**
     * Main bulk edit index — filter bar + results grid.
     */
    public function index()
    {
        $classes  = ClassModel::getClass();
        $feeTypes = FeeType::where('is_delete', 0)->where('status', 1)->orderBy('name')->get();
        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $groups   = FeeGroup::where('is_delete', 0)->orderBy('name')->get();

        $fees = collect();
        $filters = request()->only(['class_id', 'section_id', 'fee_type_id', 'academic_session_id', 'fee_group_id']);

        if (request()->has('filter')) {
            $fees = $this->service->getEditableFees($filters);
        }

        return view('tenant.sms.admin.finance.bulk_edit.index',
            compact('classes', 'feeTypes', 'sessions', 'groups', 'fees', 'filters')
        );
    }

    /**
     * Apply bulk amount update to selected fees.
     */
    public function updateAmount(Request $request)
    {
        $data = $request->validate([
            'fee_ids'    => 'required|array|min:1',
            'fee_ids.*'  => 'integer',
            'new_amount' => 'required|numeric|min:0.01',
        ]);

        $result = $this->service->bulkUpdateAmount($data['fee_ids'], $data['new_amount']);

        return back()->with('success',
            "Updated: {$result['updated']} fee(s). Skipped: {$result['skipped']} (already paid or locked)."
        );
    }

    /**
     * Apply bulk discount to selected fees.
     */
    public function applyDiscount(Request $request)
    {
        $data = $request->validate([
            'fee_ids'        => 'required|array|min:1',
            'fee_ids.*'      => 'integer',
            'discount_type'  => 'required|in:flat,percent',
            'discount_value' => 'required|numeric|min:0.01',
        ]);

        $result = $this->service->bulkApplyDiscount(
            $data['fee_ids'], $data['discount_type'], $data['discount_value']
        );

        return back()->with('success',
            "Discount applied to {$result['updated']} fee(s). Skipped {$result['skipped']} (paid/non-discountable)."
        );
    }

    /**
     * Apply bulk due date update to selected fees.
     */
    public function updateDueDate(Request $request)
    {
        $data = $request->validate([
            'fee_ids'      => 'required|array|min:1',
            'fee_ids.*'    => 'integer',
            'new_due_date' => 'required|date',
        ]);

        $result = $this->service->bulkUpdateDueDate($data['fee_ids'], $data['new_due_date']);

        return back()->with('success',
            "Due date updated for {$result['updated']} fee(s). Skipped {$result['skipped']}."
        );
    }
}
