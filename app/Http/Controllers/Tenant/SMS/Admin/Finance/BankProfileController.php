<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\BankProfile;
use App\Models\Finance\ChartOfAccount;
use Illuminate\Http\Request;

class BankProfileController extends Controller
{
    public function index()
    {
        $banks = BankProfile::orderByDesc('is_primary')->orderBy('bank_name')->get();
        $accounts = ChartOfAccount::active()->ofType('asset')->orderBy('code')->get();

        return view('tenant.sms.admin.finance.bank_profiles.index', compact('banks', 'accounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bank_name' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:255',
            'branch' => 'nullable|string|max:255',
            'swift_code' => 'nullable|string|max:20',
            'chart_account_id' => 'nullable|exists:chart_of_accounts,id',
            'qr_code' => 'nullable|image|max:2048',
            'qr_type' => 'nullable|in:static,dynamic',
            'is_primary' => 'nullable|boolean',
        ]);

        if ($request->hasFile('qr_code')) {
            $data['qr_code_path'] = $request->file('qr_code')->store('finance/qr-codes', 'public');
        }

        if (!empty($data['is_primary'])) {
            BankProfile::where('is_primary', true)->update(['is_primary' => false]);
        }

        unset($data['qr_code']);
        BankProfile::create($data);

        return redirect()->route('admin.finance.bank-profiles.index')
            ->with('success', 'Bank profile created successfully.');
    }

    public function update(Request $request, BankProfile $bankProfile)
    {
        $data = $request->validate([
            'bank_name' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:255',
            'branch' => 'nullable|string|max:255',
            'swift_code' => 'nullable|string|max:20',
            'chart_account_id' => 'nullable|exists:chart_of_accounts,id',
            'qr_code' => 'nullable|image|max:2048',
            'qr_type' => 'nullable|in:static,dynamic',
            'is_primary' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->hasFile('qr_code')) {
            $data['qr_code_path'] = $request->file('qr_code')->store('finance/qr-codes', 'public');
        }

        if (!empty($data['is_primary'])) {
            BankProfile::where('is_primary', true)
                ->where('id', '!=', $bankProfile->id)
                ->update(['is_primary' => false]);
        }

        unset($data['qr_code']);
        $bankProfile->update($data);

        return redirect()->route('admin.finance.bank-profiles.index')
            ->with('success', 'Bank profile updated.');
    }

    public function destroy(BankProfile $bankProfile)
    {
        $bankProfile->delete();

        return redirect()->route('admin.finance.bank-profiles.index')
            ->with('success', 'Bank profile deleted.');
    }
}
