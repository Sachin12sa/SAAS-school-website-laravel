<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => trim($this->name . ' ' . ($this->last_name ?? '')),
            'email'          => $this->email,
            'mobile_number'  => $this->mobile_number ?? null,
            'gender'         => $this->gender        ?? null,
            'date_of_birth'  => $this->date_of_birth?->toDateString(),
            'blood_group'    => $this->blood_group   ?? null,
            'address'        => $this->address       ?? null,
            'avatar'         => $this->profileUrl(),
            'user_type'      => $this->user_type,
            'designation'    => $this->designation?->name ?? null,
            'joining_date'   => $this->joining_date instanceof \Carbon\Carbon
                                    ? $this->joining_date->toDateString()
                                    : $this->joining_date,
            'fcm_token'      => $this->fcm_token     ?? null,
        ];
    }
}
