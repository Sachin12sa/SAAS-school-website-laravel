<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\CmsPageSection;
use App\Models\PageHero;
use Illuminate\Http\Request;

class AdmissionController extends Controller
{
    public function show()
    {
        $sections = CmsPageSection::forPage(tenant('id'), 'admission');
        $hero     = PageHero::forPage('admissions');
        return view('tenant.website.admissions', compact('sections', 'hero'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_name'       => ['required', 'string', 'max:150'],
            'date_of_birth'      => ['required', 'date', 'before:today'],
            'gender'             => ['required', 'in:male,female,other'],
            'applying_for_class' => ['required', 'string', 'max:50'],
            'parent_name'        => ['required', 'string', 'max:150'],
            'parent_email'       => ['required', 'email', 'max:200'],
            'parent_phone'       => ['required', 'string', 'max:20'],
            'address'            => ['nullable', 'string', 'max:500'],
            'message'            => ['nullable', 'string', 'max:1000'],
        ]);

        Admission::create($data);

        return back()->with('success', 'Application submitted! Our admissions team will contact you within 2 business days.');
    }
}