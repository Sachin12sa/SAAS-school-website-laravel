<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeType;
use App\Services\FeeService;
use Illuminate\Http\Request;

class FeeTypeController extends Controller
{
    public function __construct(private FeeService $service) {}

    public function index()
    {
        return view('tenant.sms.admin.fee_type.list', [
            'getRecord' => FeeType::getRecord(),
        ]);
    }

    public function create()
    {
        return view('tenant.sms.admin.fee_type.add');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'amount'      => 'required|numeric|min:0',
            'frequency'   => 'required|in:monthly,quarterly,yearly,one_time',
            'description' => 'nullable|string',
            'status'      => 'nullable|in:0,1',
        ]);

        $this->service->createFeeType($data);

        return redirect(url('admin/fee_type/list'))
            ->with('success', 'Fee type created successfully.');
    }

    public function edit(int $id)
    {
        return view('tenant.sms.admin.fee_type.edit', [
            'getRecord' => FeeType::getSingle($id),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'amount'      => 'required|numeric|min:0',
            'frequency'   => 'required|in:monthly,quarterly,yearly,one_time',
            'description' => 'nullable|string',
            'status'      => 'nullable|in:0,1',
        ]);

        $ft = FeeType::getSingle($id);
        $this->service->updateFeeType($ft, $data);

        return redirect(url('admin/fee_type/list'))
            ->with('success', 'Fee type updated successfully.');
    }

    public function destroy(int $id)
    {
        $ft = FeeType::getSingle($id);
        $this->service->deleteFeeType($ft);

        return redirect(url('admin/fee_type/list'))
            ->with('success', 'Fee type deleted.');
    }
}
