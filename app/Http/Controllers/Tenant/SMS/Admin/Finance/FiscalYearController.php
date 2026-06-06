<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\FiscalYear;
use App\Services\Finance\FiscalYearService;
use Illuminate\Http\Request;

class FiscalYearController extends Controller
{
    public function __construct(private FiscalYearService $service) {}

    public function index()
    {
        $fiscalYears = FiscalYear::orderByDesc('start_date')->get();
        return view('tenant.sms.admin.finance.fiscal_years.index', compact('fiscalYears'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'bs_label' => 'nullable|string|max:20',
            'is_current' => 'nullable|boolean',
        ]);

        try {
            $this->service->create($data);
            return redirect()->route('admin.finance.fiscal-years.index')
                ->with('success', 'Fiscal year created successfully.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'bs_label' => 'nullable|string|max:20',
            'is_current' => 'nullable|boolean',
        ]);

        try {
            $this->service->update($id, $data);
            return redirect()->route('admin.finance.fiscal-years.index')
                ->with('success', 'Fiscal year updated successfully.');
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function lock(int $id)
    {
        $this->service->lock($id);
        return back()->with('success', 'Fiscal year locked.');
    }

    public function unlock(int $id)
    {
        $this->service->unlock($id);
        return back()->with('success', 'Fiscal year unlocked.');
    }

    public function destroy(int $id)
    {
        try {
            $this->service->delete($id);
            return redirect()->route('admin.finance.fiscal-years.index')
                ->with('success', 'Fiscal year deleted.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
