<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => trim($this->name.' '.($this->last_name ?? '')),
            'first_name' => $this->name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'username' => $this->username,
            'mobile_number' => $this->mobile_number,
            'user_type' => (int) $this->user_type,
            'role_label' => $this->roleLabel(),
            'avatar' => $this->profileUrl(),   // absolute URL via url()
            'initials' => $this->initials(),
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth ? Carbon::parse($this->date_of_birth)->toDateString() : null,
            'blood_group' => $this->blood_group,
            // Student-specific
            'admission_number' => $this->when($this->user_type == 3, $this->admission_number),
            'roll_number' => $this->when($this->user_type == 3, $this->roll_number),
            'class_id' => $this->when(in_array($this->user_type, [2, 3]), $this->class_id),
            'section_id' => $this->when($this->user_type == 3, $this->section_id),
            // Employee-specific
            'department_id' => $this->when($this->user_type == 2, $this->department_id),
            'designation_id' => $this->when($this->user_type == 2, $this->designation_id),
            // staff_role — drives Flutter mobile app dashboard routing
            // Values: principal | vice_principal | teacher | librarian |
            //         accountant | receptionist | cooking_staff | other_staff
            'designation' => $this->when(
                $this->user_type == 2,
                $this->staff_role ?? $this->inferStaffRole()
            ),
            'designation_label' => $this->when($this->user_type == 2, $this->designationLabel()),
            'joining_date' => $this->when($this->user_type == 2, $this->joining_date ? Carbon::parse($this->joining_date)->toDateString() : null),
            // Contact & social
            'current_address' => $this->current_address,
            'facebook' => $this->facebook,
            'twitter' => $this->twitter,
            'linkedin' => $this->linkedin,
            // Status
            'status' => $this->status,
            // School context — populated in tenant requests
            'school_name' => tenancy()->initialized ? (tenant('name') ?? null) : null,
        ];
    }

    private function roleLabel(): string
    {
        return match ((int) $this->user_type) {
            0 => 'CMS User',
            1 => 'School Admin',
            2 => $this->designationLabel(),
            3 => 'Student',
            4 => 'Parent',
            default => 'User',
        };
    }

    private function designationLabel(): string
    {
        if ($this->user_type != 2) {
            return '';
        }

        $role = $this->staff_role ?? $this->inferStaffRole();

        return match ($role) {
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

    /**
     * Infer staff_role from the free-text designation name (designation_id FK)
     * when the staff_role column is not explicitly set.
     * Used as a fallback so users like "King" who have designation="Principle"
     * in the web admin get the correct role on mobile.
     */
    private function inferStaffRole(): string
    {
        $name = strtolower(trim(
            $this->designationModel()?->name ?? ''
        ));

        if (str_contains($name, 'vice') && str_contains($name, 'principal')) {
            return 'vice_principal';
        }
        if (str_contains($name, 'principal') || str_contains($name, 'principle')) {
            return 'principal';
        }
        if (str_contains($name, 'librarian') || str_contains($name, 'library')) {
            return 'librarian';
        }
        if (str_contains($name, 'accountant') || str_contains($name, 'account')) {
            return 'accountant';
        }
        if (str_contains($name, 'receptionist') || str_contains($name, 'reception')) {
            return 'receptionist';
        }
        if (str_contains($name, 'cook') || str_contains($name, 'canteen') || str_contains($name, 'kitchen')) {
            return 'cooking_staff';
        }
        if (str_contains($name, 'teacher') || str_contains($name, 'instructor') || str_contains($name, 'lecturer')) {
            return 'teacher';
        }

        return 'other_staff';
    }
}
