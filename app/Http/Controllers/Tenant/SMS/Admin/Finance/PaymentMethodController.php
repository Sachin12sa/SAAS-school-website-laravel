<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\ChartOfAccount;
use App\Models\Finance\PaymentMethodMapping;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    public function index()
    {
        $methods = PaymentMethodMapping::with('chartAccount')->ordered()->get();
        $accounts = ChartOfAccount::active()->ofType('asset')->orderBy('code')->get();

        return view('tenant.sms.admin.finance.payment_methods.index', compact('methods', 'accounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'method_key' => 'required|string|max:30',
            'display_name' => 'required|string|max:255',
            'chart_account_id' => 'required|exists:chart_of_accounts,id',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        PaymentMethodMapping::create($data);

        return redirect()->route('admin.finance.payment-methods.index')
            ->with('success', 'Payment method mapped successfully.');
    }

    public function update(Request $request, PaymentMethodMapping $paymentMethod)
    {
        $data = $request->validate([
            'display_name' => 'required|string|max:255',
            'chart_account_id' => 'required|exists:chart_of_accounts,id',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $paymentMethod->update($data);

        return redirect()->route('admin.finance.payment-methods.index')
            ->with('success', 'Payment method updated.');
    }

    public function destroy(PaymentMethodMapping $paymentMethod)
    {
        $paymentMethod->delete();

        return redirect()->route('admin.finance.payment-methods.index')
            ->with('success', 'Payment method removed.');
    }
}
