<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\ChartOfAccount;
use Illuminate\Http\Request;

class ChartOfAccountController extends Controller
{
    public function index()
    {
        $accounts = ChartOfAccount::with('children')
            ->whereNull('parent_id')
            ->orderBy('code')
            ->get();

        return view('tenant.sms.admin.finance.chart_of_accounts.index', compact('accounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20',
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'parent_id' => 'nullable|exists:chart_of_accounts,id',
            'description' => 'nullable|string|max:255',
        ]);

        $data['is_system'] = false;
        $data['created_by'] = auth()->id();

        ChartOfAccount::create($data);

        return redirect()->route('admin.finance.chart-of-accounts.index')
            ->with('success', 'Account created successfully.');
    }

    public function update(Request $request, ChartOfAccount $account)
    {
        if ($account->is_system) {
            return back()->with('error', 'System accounts cannot be modified.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $account->update($data);

        return redirect()->route('admin.finance.chart-of-accounts.index')
            ->with('success', 'Account updated successfully.');
    }

    public function destroy(ChartOfAccount $account)
    {
        if ($account->is_system) {
            return back()->with('error', 'System accounts cannot be deleted.');
        }

        if ($account->journalLines()->exists()) {
            return back()->with('error', 'Cannot delete an account with journal entries.');
        }

        if ($account->children()->exists()) {
            return back()->with('error', 'Cannot delete an account that has child accounts.');
        }

        $account->delete();

        return redirect()->route('admin.finance.chart-of-accounts.index')
            ->with('success', 'Account deleted successfully.');
    }
}
