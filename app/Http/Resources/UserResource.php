<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => trim($this->name . ' ' . ($this->last_name ?? '')),
            'first_name'       => $this->name,
            'last_name'        => $this->last_name,
            'email'            => $this->email,
            'username'         => $this->username,
            'mobile_number'    => $this->mobile_number,
            'user_type'        => (int) $this->user_type,
            'role_label'       => $this->roleLabel(),
            'avatar'           => $this->profileUrl(),   // absolute URL via url()
            'initials'         => $this->initials(),
            'gender'           => $this->gender,
            'date_of_birth'    => $this->date_of_birth?->toDateString(),
            'blood_group'      => $this->blood_group,
            // Student-specific
            'admission_number' => $this->when($this->user_type == 3, $this->admission_number),
            'roll_number'      => $this->when($this->user_type == 3, $this->roll_number),
            'class_id'         => $this->when(in_array($this->user_type, [2, 3]), $this->class_id),
            'section_id'       => $this->when($this->user_type == 3, $this->section_id),
            // Employee-specific
            'department_id'    => $this->when($this->user_type == 2, $this->department_id),
            'designation_id'   => $this->when($this->user_type == 2, $this->designation_id),
            // designation string — drives Flutter mobile app dashboard routing
            // Values: principal | vice_principal | teacher | librarian |
            //         accountant | receptionist | cooking_staff | other_staff
            'designation'      => $this->when(
                $this->user_type == 2,
                $this->designation ?? 'other_staff'
            ),
            'designation_label' => $this->when($this->user_type == 2, $this->designationLabel()),
            'joining_date'     => $this->when($this->user_type == 2, $this->joining_date?->toDateString()),
            // Contact & social
            'current_address'  => $this->current_address,
            'facebook'         => $this->facebook,
            'twitter'          => $this->twitter,
            'linkedin'         => $this->linkedin,
            // Status
            'status'           => $this->status,
        ];
    }

    private function roleLabel(): string
    {
        return match ((int) $this->user_type) {
            0 => 'CMS User',
            1 => 'School Admin',
            2 => $this->designationLabel(), // use designation label for employees
            3 => 'Student',
            4 => 'Parent',
            5 => 'Accountant',
            6 => 'Librarian',
            default => 'User',
        };
    }

    private function designationLabel(): string
    {
        if ($this->user_type != 2) {
            return '';
        }

        return match ($this->designation) {
            'principal'      => 'Principal',
            'vice_principal' => 'Vice Principal',
            'teacher'        => 'Teacher',
            'librarian'      => 'Librarian',
            'accountant'     => 'Accountant',
            'receptionist'   => 'Receptionist',
            'cooking_staff'  => 'Cooking Staff',
            'other_staff'    => 'Staff',
            default          => 'Staff',
        };
    }
}
