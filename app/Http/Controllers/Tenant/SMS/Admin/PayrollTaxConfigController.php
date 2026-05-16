<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\PayrollTaxConfig;
use Illuminate\Http\Request;

class PayrollTaxConfigController extends Controller
{
    public function index()
    {
        $configs = PayrollTaxConfig::orderBy('fiscal_year')
            ->orderBy('gender')
            ->orderBy('marital_status')
            ->orderBy('slab_min')
            ->get()
            ->groupBy(fn ($c) => $c->fiscal_year . '|' . $c->gender . '|' . $c->marital_status);

        $fiscalYears = PayrollTaxConfig::distinct()->orderByDesc('fiscal_year')->pluck('fiscal_year');

        return view('tenant.sms.admin.payroll.tax_config.index', compact('configs', 'fiscalYears'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fiscal_year'    => 'required|string|max:10',
            'gender'         => 'required|in:male,female,other',
            'marital_status' => 'required|in:single,couple',
            'slab_min'       => 'required|numeric|min:0',
            'slab_max'       => 'nullable|numeric|gt:slab_min',
            'rate'           => 'required|numeric|min:0|max:100',
        ]);

        PayrollTaxConfig::create($data + [
            'is_active' => true,
            'tenant_id' => tenancy()->initialized ? tenant('id') : null,
        ]);

        return back()->with('success', 'Tax slab added.');
    }

    public function update(Request $request, PayrollTaxConfig $payrollTaxConfig)
    {
        $data = $request->validate([
            'rate'      => 'required|numeric|min:0|max:100',
            'is_active' => 'boolean',
        ]);

        $payrollTaxConfig->update($data);

        return back()->with('success', 'Tax slab updated.');
    }
}
