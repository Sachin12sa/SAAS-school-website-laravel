<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FeeGroup;
use App\Models\FeeGroupItem;
use App\Models\FeeType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeeGroupController extends Controller
{
    public function store(Request $request)
    {
        // Use Rule::exists with tenant_id constraint to avoid bypassing global scope
        $tenantId = tenant('id');

        $data = $request->validate([
            'name'                => 'required|string|max:255',
            'description'         => 'nullable|string',
            'academic_session_id' => 'nullable|exists:academic_sessions,id',
            'fee_type_ids'        => 'nullable|array',
            'fee_type_ids.*'      => [
                'nullable',
                Rule::exists('fee_types', 'id')
                    ->where('tenant_id', $tenantId)
                    ->where('is_delete', 0),
            ],
            'amounts'    => 'nullable|array',
            'amounts.*'  => 'nullable|numeric|min:0',
            'due_dates'  => 'nullable|array',
            'due_dates.*'=> 'nullable|date',
        ]);

        $group = FeeGroup::create([
            'name'                => $data['name'],
            'description'         => $data['description'] ?? null,
            'academic_session_id' => $data['academic_session_id'] ?? null,
            'status'              => 1,
            'created_by'          => auth()->id(),
        ]);

        foreach ($data['fee_type_ids'] ?? [] as $i => $typeId) {
            if (!$typeId) {
                continue;
            }
            $ft = FeeType::find($typeId);
            if (!$ft) {
                continue;
            }
            FeeGroupItem::create([
                'fee_group_id' => $group->id,
                'fee_type_id'  => $typeId,
                'amount'       => isset($data['amounts'][$i]) && $data['amounts'][$i] > 0
                    ? $data['amounts'][$i]
                    : $ft->amount,
                'due_date'     => $data['due_dates'][$i] ?? null,
            ]);
        }

        return redirect()->route('admin.finance.fee-types.index')
            ->with('success', "Fee group \"{$group->name}\" created with " . ($group->items()->count()) . " fee type(s).");
    }

    public function update(Request $request, FeeGroup $feeGroup)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $feeGroup->update($data);

        return redirect()->route('admin.finance.fee-types.index')
            ->with('success', "Fee group \"{$feeGroup->name}\" updated.");
    }

    public function destroy(FeeGroup $feeGroup)
    {
        $name = $feeGroup->name;
        $feeGroup->items()->delete();
        $feeGroup->update(['is_delete' => 1, 'status' => 0]);

        return redirect()->route('admin.finance.fee-types.index')
            ->with('success', "Fee group \"{$name}\" deleted.");
    }
}
