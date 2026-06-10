<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\PayrollTaxConfig;
use Illuminate\Http\Request;

/**
 * PayrollTaxConfig is deliberately NOT tenant-scoped: rows with a NULL
 * tenant_id are platform-wide default slabs, rows with a tenant_id are a
 * school's overrides. Every query here must therefore filter to
 * "this tenant OR global", and writes may only ever touch this tenant's rows.
 */
class PayrollTaxConfigController extends Controller
{
    public function index()
    {
        $visible = PayrollTaxConfig::query()
            ->where(function ($q) {
                $q->where('tenant_id', tenant('id'))->orWhereNull('tenant_id');
            });

        $configs = (clone $visible)
            ->orderBy('fiscal_year')
            ->orderBy('gender')
            ->orderBy('marital_status')
            ->orderBy('slab_min')
            ->get()
            ->groupBy('fiscal_year');

        $fiscalYears = (clone $visible)
            ->distinct()
            ->orderByDesc('fiscal_year')
            ->pluck('fiscal_year');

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
        // A school may only edit its own overrides — never another school's
        // rows, and never the platform-wide defaults (tenant_id = NULL).
        abort_unless((string) $payrollTaxConfig->tenant_id === (string) tenant('id'), 404);

        $data = $request->validate([
            'rate'      => 'required|numeric|min:0|max:100',
            'is_active' => 'boolean',
        ]);

        $payrollTaxConfig->update($data);

        return back()->with('success', 'Tax slab updated.');
    }
}
