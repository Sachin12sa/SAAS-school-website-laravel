<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\Finance\ChartOfAccount;
use Illuminate\Http\Request;

class FeeTypeController extends Controller
{
    public function index()
    {
        $feeTypes = FeeType::where('is_delete', 0)
            ->with('chartAccount')
            ->orderBy('name')
            ->get();

        $feeGroups = FeeGroup::where('is_delete', 0)
            ->with('itemsWithType')
            ->orderBy('name')
            ->get();

        return view('tenant.sms.admin.finance.fee_types.index', compact('feeTypes', 'feeGroups'));
    }

    public function create()
    {
        $accounts = ChartOfAccount::active()->ofType('revenue')->orderBy('code')->get();
        $feeGroups = FeeGroup::where('is_delete', 0)->orderBy('name')->get();

        return view('tenant.sms.admin.finance.fee_types.create_edit', [
            'feeType' => null,
            'accounts' => $accounts,
            'feeGroups' => $feeGroups,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'frequency' => 'required|in:monthly,quarterly,yearly,one_time',
            'fee_category' => 'nullable|string|max:30',
            'late_fee_per_day' => 'nullable|numeric|min:0',
            'is_recurring' => 'nullable|boolean',
            'is_discountable' => 'nullable|boolean',
            'is_advanceable' => 'nullable|boolean',
            'chart_account_id' => 'nullable|exists:chart_of_accounts,id',
            'description' => 'nullable|string',
        ]);

        $data['is_recurring']     = $request->boolean('is_recurring');
        $data['is_discountable']  = $request->has('is_discountable') ? $request->boolean('is_discountable') : true;
        $data['is_advanceable']   = $request->boolean('is_advanceable');
        $data['late_fee_per_day'] = (float) ($data['late_fee_per_day'] ?? 0);  // default 0 — never null
        $data['fee_category']     = $data['fee_category'] ?? 'academic';
        $data['status']           = 1;
        $data['is_delete']        = 0;
        $data['created_by']       = auth()->id();

        $feeType = FeeType::create($data);

        // Inline group assignment
        if ($request->filled('fee_group_id')) {
            \App\Models\FeeGroupItem::create([
                'fee_group_id' => $request->input('fee_group_id'),
                'fee_type_id' => $feeType->id,
                'amount' => $data['amount'],
            ]);
        }

        return redirect()->route('admin.finance.fee-types.index')
            ->with('success', 'Fee type created successfully.');
    }

    public function edit(int $id)
    {
        $feeType = FeeType::findOrFail($id);
        $accounts = ChartOfAccount::active()->ofType('revenue')->orderBy('code')->get();
        $feeGroups = FeeGroup::where('is_delete', 0)->orderBy('name')->get();

        return view('tenant.sms.admin.finance.fee_types.create_edit', compact('feeType', 'accounts', 'feeGroups'));
    }

    public function update(Request $request, int $id)
    {
        $feeType = FeeType::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'frequency' => 'required|in:monthly,quarterly,yearly,one_time',
            'fee_category' => 'nullable|string|max:30',
            'late_fee_per_day' => 'nullable|numeric|min:0',
            'is_recurring' => 'nullable|boolean',
            'is_discountable' => 'nullable|boolean',
            'is_advanceable' => 'nullable|boolean',
            'chart_account_id' => 'nullable|exists:chart_of_accounts,id',
            'description' => 'nullable|string',
        ]);

        $data['is_recurring']     = $request->boolean('is_recurring');
        $data['is_discountable']  = $request->boolean('is_discountable');
        $data['is_advanceable']   = $request->boolean('is_advanceable');
        $data['late_fee_per_day'] = (float) ($data['late_fee_per_day'] ?? 0);
        $data['fee_category']     = $data['fee_category'] ?? 'academic';

        $feeType->update($data);

        return redirect()->route('admin.finance.fee-types.index')
            ->with('success', 'Fee type updated.');
    }

    public function destroy(int $id)
    {
        $feeType = FeeType::findOrFail($id);

        // Cannot delete if used in any invoice lines (published invoices)
        $invoiceCount = \App\Models\Finance\InvoiceLine::where('fee_type_id', $id)->count();
        if ($invoiceCount > 0) {
            return redirect()->route('admin.finance.fee-types.index')
                ->with('error', "Cannot delete \"{$feeType->name}\" — it is referenced in {$invoiceCount} invoice line(s). Edit it to rename instead.");
        }

        // Also check fee group items
        \App\Models\FeeGroupItem::where('fee_type_id', $id)->delete();

        // Hard delete — permanent removal from database
        $name = $feeType->name;
        $feeType->delete();

        return redirect()->route('admin.finance.fee-types.index')
            ->with('success', "Fee type \"{$name}\" permanently deleted.");
    }
}
