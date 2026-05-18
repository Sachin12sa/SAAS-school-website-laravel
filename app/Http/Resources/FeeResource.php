<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $finalAmount = (float) ($this->final_amount ?? $this->amount ?? 0);
        $paidAmount  = (float) ($this->paid_amount  ?? 0);
        $balance     = max(0, $finalAmount - $paidAmount);

        $dueDate = $this->due_date instanceof \Carbon\Carbon
            ? $this->due_date
            : ($this->due_date ? \Carbon\Carbon::parse($this->due_date) : null);

        return [
            'id'             => $this->id,
            'fee_type'       => $this->feeType?->name ?? $this->fee_type_name ?? null,
            'amount'         => (float) ($this->amount        ?? 0),
            'discount_value' => (float) ($this->discount_value ?? $this->discount ?? 0),
            'fine'           => (float) ($this->fine           ?? 0),
            'final_amount'   => $finalAmount,
            'paid_amount'    => $paidAmount,
            'balance'        => $balance,
            'status'         => $this->status ?? ($balance <= 0 ? 'paid' : 'unpaid'),
            'due_date'       => $dueDate?->toDateString(),
            'payment_date'   => $this->payment_date instanceof \Carbon\Carbon
                                    ? $this->payment_date->toDateString()
                                    : $this->payment_date,
            'payment_method' => $this->payment_method ?? null,
            'receipt_no'     => $this->receipt_no     ?? null,
            'is_overdue'     => $this->status !== 'paid' && $dueDate?->isPast(),
        ];
    }
}
