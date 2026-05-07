<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'fee_type'       => $this->feeType?->name ?? $this->fee_type_name ?? null,
            'amount'         => (float) $this->amount,
            'paid_amount'    => (float) ($this->paid_amount ?? 0),
            'discount'       => (float) ($this->discount ?? 0),
            'fine'           => (float) ($this->fine ?? 0),
            'due_amount'     => (float) ($this->due_amount ?? ($this->amount - ($this->paid_amount ?? 0))),
            'status'         => $this->status,   // paid / partial / unpaid
            'due_date'       => $this->due_date instanceof \Carbon\Carbon
                                    ? $this->due_date->toDateString()
                                    : $this->due_date,
            'payment_date'   => $this->payment_date instanceof \Carbon\Carbon
                                    ? $this->payment_date->toDateString()
                                    : $this->payment_date,
            'payment_method' => $this->payment_method ?? null,
            'receipt_no'     => $this->receipt_no ?? null,
        ];
    }
}
